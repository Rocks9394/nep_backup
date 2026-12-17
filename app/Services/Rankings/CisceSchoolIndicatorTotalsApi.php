<?php

namespace App\Services\Rankings;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * STAGE 2 of the school rankings (runs on GoForFit): fetches every page of CISCE's per-school ranking totals
 * for an academic year.
 *
 * CISCE counts its own schools with the same SchoolIndicatorTotals class (php artisan rankings:snapshot) and
 * serves the saved totals at /api/school-indicator-totals (SchoolIndicatorTotalsController on the CISCE site).
 * Settings: services.rankings.cisce_totals_url (RANKINGS_CISCE_TOTALS_URL) and cisce_token (RANKINGS_CISCE_TOKEN).
 *
 * It returns all schools or throws: a missing page or an invalid row must never leave a partial CISCE list.
 */
class CisceSchoolIndicatorTotalsApi
{
    /**
     * Schools asked for per page (the API allows at most 1,000).
     */
    private const PER_PAGE = 1000;

    /**
     * A safety limit: 200 pages of 1,000 schools is far more than CISCE has.
     */
    private const MAX_PAGES = 200;

    /**
     * How long one page request may take before it fails.
     */
    private const TIMEOUT_SECONDS = 60;

    /**
     * Fetches all pages of CISCE's totals and returns them with the time CISCE counted them.
     *
     * Steps:
     * 1. Stop at once if no CISCE token is configured.
     * 2. Fetch page 1, 2, 3 ... until meta.last_page.
     * 3. Every page must carry the same generated_at; if it changes, CISCE saved new totals while we were
     *    reading, so the pages would mix two snapshots → fail and try again on the next run.
     * 4. Check every school row (validSchool); one invalid row fails the whole fetch.
     *
     * Example: CISCE has 1,850 schools → page 1 (1,000 schools) + page 2 (850 schools)
     *          → ['generated_at' => 2026-12-14 01:00, 'schools' => [1,850 rows]].
     *
     * @return array{generated_at: CarbonImmutable, schools: array<int, array{school_code: string, school_name: ?string, state: ?string, district: ?string, region: ?string, zone: ?string, health: array{positive: int, total: int}, fitness: array{positive: int, total: int}, cwsn_fitness: array{positive: int, total: int}}>}
     *
     * @throws RuntimeException
     */
    public function fetchAll(string $academicYear): array
    {
        $token = (string) config('services.rankings.cisce_token');

        if ($token === '') {
            throw new RuntimeException('No CISCE rankings token is configured (RANKINGS_CISCE_TOKEN).');
        }

        $schools = [];
        $generatedAt = null;
        $page = 1;

        do {
            $payload = $this->fetchPage($academicYear, $page, $token);
            $pageGeneratedAt = $this->parseGeneratedAt($payload['generated_at'] ?? null);

            if ($generatedAt !== null && ! $pageGeneratedAt->equalTo($generatedAt)) {
                throw new RuntimeException('CISCE totals changed while they were being fetched; try again.');
            }

            $generatedAt = $pageGeneratedAt;

            foreach ($payload['data'] as $row) {
                $school = $this->validSchool($row);
                $schools[$school['school_code']] = $school;
            }

            $lastPage = (int) $payload['meta']['last_page'];
            $page++;
        } while ($page <= $lastPage && $page <= self::MAX_PAGES);

        if ($lastPage > self::MAX_PAGES) {
            throw new RuntimeException('CISCE returned more pages than allowed.');
        }

        return [
            'generated_at' => $generatedAt,
            'schools' => array_values($schools),
        ];
    }

    /**
     * Fetches one page of CISCE's totals and checks that the response is the one asked for.
     *
     * A failed request is retried twice, 2 seconds apart. The page is refused (exception) when the HTTP status
     * is not 2xx, or when the academic year, the source ("cisce"), the data list or meta.last_page is wrong.
     *
     * Example request: GET {cisce_totals_url}?academic_year=2026-2027&page=2&per_page=1000 with "Authorization: Bearer {token}".
     *
     * @return array{generated_at: mixed, data: array<int, mixed>, meta: array{last_page: int}}
     *
     * @throws RuntimeException
     */
    private function fetchPage(string $academicYear, int $page, string $token): array
    {
        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)
                ->retry(2, 2000, throw: false)
                ->withToken($token)
                ->acceptJson()
                ->get((string) config('services.rankings.cisce_totals_url'), [
                    'academic_year' => $academicYear,
                    'page' => $page,
                    'per_page' => self::PER_PAGE,
                ]);
        } catch (Throwable $exception) {
            throw new RuntimeException("CISCE totals page {$page} could not be fetched: ".$exception->getMessage(), previous: $exception);
        }

        if (! $response->successful()) {
            throw new RuntimeException("CISCE totals page {$page} returned HTTP {$response->status()}.");
        }

        $payload = $response->json();

        if (
            ! is_array($payload)
            || ($payload['academic_year'] ?? null) !== $academicYear
            || ($payload['source'] ?? null) !== 'cisce'
            || ! is_array($payload['data'] ?? null)
            || ! is_numeric($payload['meta']['last_page'] ?? null)
            || (int) $payload['meta']['last_page'] < $page
        ) {
            throw new RuntimeException("CISCE totals page {$page} is not a valid response.");
        }

        return $payload;
    }

    /**
     * Checks and cleans one school row from CISCE.
     *
     * The school code must be set; texts are trimmed (empty → null); for every indicator, positive and total must be
     * whole numbers of 0 or more, and positive can't be more than total.
     *
     * Example: ['school_code' => ' 400123 ', 'health' => ['positive' => 70, 'total' => 200], ...] → school code "400123".
     *          ['school_code' => '400124', 'health' => ['positive' => 210, 'total' => 200], ...] → exception (positive > total).
     *
     * @return array{school_code: string, school_name: ?string, state: ?string, district: ?string, region: ?string, zone: ?string, health: array{positive: int, total: int}, fitness: array{positive: int, total: int}, cwsn_fitness: array{positive: int, total: int}}
     *
     * @throws RuntimeException
     */
    private function validSchool(mixed $row): array
    {
        $schoolCode = is_array($row) && is_string($row['school_code'] ?? null) ? trim($row['school_code']) : '';

        if ($schoolCode === '') {
            throw new RuntimeException('A CISCE school has no school code.');
        }

        $school = ['school_code' => $schoolCode];

        foreach (['school_name', 'state', 'district', 'region', 'zone'] as $field) {
            $value = $row[$field] ?? null;
            $school[$field] = is_string($value) && trim($value) !== '' ? trim($value) : null;
        }

        foreach (SchoolIndicatorTotals::INDICATORS as $indicator) {
            $positive = $row[$indicator]['positive'] ?? null;
            $total = $row[$indicator]['total'] ?? null;

            if (
                filter_var($positive, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false
                || filter_var($total, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false
                || (int) $positive > (int) $total
            ) {
                throw new RuntimeException("CISCE school {$schoolCode} has invalid {$indicator} counts.");
            }

            $school[$indicator] = ['positive' => (int) $positive, 'total' => (int) $total];
        }

        return $school;
    }

    /**
     * Reads the generated_at time of a page. Example: "2026-12-14T01:00:12+05:30" → that time; "" or "abc" → exception.
     *
     * @throws RuntimeException
     */
    private function parseGeneratedAt(mixed $generatedAt): CarbonImmutable
    {
        try {
            return CarbonImmutable::parse((string) $generatedAt);
        } catch (Throwable) {
            throw new RuntimeException('CISCE totals have no valid generated_at time.');
        }
    }
}
