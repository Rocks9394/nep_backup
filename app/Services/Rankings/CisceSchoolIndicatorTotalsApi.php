<?php

namespace App\Services\Rankings;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Fetches every page of CISCE's per-school ranking totals for an academic year.
 *
 * It returns all schools or throws: a missing page or an invalid row must never leave a partial CISCE list.
 */
class CisceSchoolIndicatorTotalsApi
{
    private const PER_PAGE = 1000;

    /**
     * A safety limit: 200 pages of 1,000 schools is far more than CISCE has.
     */
    private const MAX_PAGES = 200;

    private const TIMEOUT_SECONDS = 60;

    /**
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
