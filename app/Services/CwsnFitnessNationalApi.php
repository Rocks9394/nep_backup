<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;
use UnexpectedValueException;

class CwsnFitnessNationalApi
{
    /**
     * The CWSN fitness tests (skill_reports ids) that have national data, for validating requests.
     *
     * @var array<int, int>
     */
    public const TEST_IDS = [29, 30, 32, 35, 36, 37, 43, 44, 45, 46, 47, 48, 49, 55, 56, 57, 58];

    /**
     * Path of the API on the CISCE host; the host comes from services.cisce.base_url (CISCE_API_BASE_URL).
     */
    private const ENDPOINT_PATH = '/api/national-cwsn-fitness-data';

    private const CACHE_KEY_PREFIX = 'analytics-dashboard.national-cwsn-fitness-summary.';

    /**
     * NATIONAL DATA REFRESH (added 23-12-2026): the summary of a year and test ('all', or one test id since the CHART
     * LINES change) saved by refresh() (the hourly analytics:refresh-national-data command), kept until the next
     * successful refresh of that year and test replaces it.
     */
    private const SAVED_CACHE_KEY_PREFIX = 'analytics-dashboard.national-cwsn-fitness-summary.saved.';

    /**
     * The cached summary is fresh for an hour, then served stale for up to a day
     * while it is refreshed in the background after the response is sent.
     */
    private const CACHE_FRESH_SECONDS = 3600;

    private const CACHE_STALE_SECONDS = 86400;

    /**
     * After a failed request, skip the API for this long so every request does not wait on it.
     */
    private const FAILURE_BACKOFF_SECONDS = 300;

    /**
     * The CISCE API can take more than 30 seconds to respond.
     */
    private const TIMEOUT_SECONDS = 60;

    /**
     * Fetch the national CWSN fitness zone summary for an academic year and test ('all' for every test).
     *
     * @return array{
     *     total_results: int|float|string,
     *     categories: array<string, array{count: int|float|string, percentage: int|float|string}>
     * }
     *
     * @throws RuntimeException when the API fails, returns an invalid response, or failed within the backoff period
     */
    public function fetchSummary(string $academicYear, string $testId): array
    {
        $cacheKey = self::CACHE_KEY_PREFIX.sha1($academicYear.'|'.$testId);
        $failureCacheKey = $cacheKey.'.failed';

        if (Cache::has($failureCacheKey)) {
            throw new RuntimeException('The national CWSN fitness API failed recently; it is skipped for now.');
        }

        try {
            return Cache::flexible(
                $cacheKey,
                [self::CACHE_FRESH_SECONDS, self::CACHE_STALE_SECONDS],
                fn (): array => $this->requestSummary($academicYear, $testId)
            );
        } catch (Throwable $exception) {
            Cache::put($failureCacheKey, true, self::FAILURE_BACKOFF_SECONDS);

            throw $exception;
        }
    }

    /**
     * NATIONAL DATA REFRESH (added 23-12-2026): the national CWSN summary of a year, for all tests ('all') or (CHART
     * LINES, 23-12-2026) one test id such as '36', read from what is already saved; it never contacts the site.
     * Uses the copy saved by refresh(), else the copy fetchSummary() cached earlier, else null (the national
     * comparison and the CWSN chart then show the national figure as unavailable).
     *
     * @return array{total_results: int|float|string, categories: array<string, array{count: int|float|string, percentage: int|float|string}>}|null
     */
    public function cachedSummary(string $academicYear, string $testId = 'all'): ?array
    {
        $key = sha1($academicYear.'|'.$testId);

        foreach ([self::SAVED_CACHE_KEY_PREFIX.$key, self::CACHE_KEY_PREFIX.$key] as $cacheKey) {
            $summary = Cache::get($cacheKey);

            if (is_array($summary) && is_numeric($summary['total_results'] ?? null)) {
                return $summary;
            }
        }

        return null;
    }

    /**
     * NATIONAL DATA REFRESH (added 23-12-2026): asks the site for a year's summary, for all tests or (CHART LINES,
     * 23-12-2026) one test id, and saves it for cachedSummary(). Returns it, or null when the site fails; the last
     * saved copy is then kept.
     *
     * @return array{total_results: int|float|string, categories: array<string, array{count: int|float|string, percentage: int|float|string}>}|null
     */
    public function refresh(string $academicYear, string $testId = 'all'): ?array
    {
        try {
            $summary = $this->requestSummary($academicYear, $testId);
        } catch (Throwable $exception) {
            Log::warning('National CWSN fitness refresh failed; the last saved copy is kept.', [
                'academic_year' => $academicYear,
                'test_id' => $testId,
                'error' => $exception->getMessage(),
            ]);

            return null;
        }

        Cache::forever(self::SAVED_CACHE_KEY_PREFIX.sha1($academicYear.'|'.$testId), $summary);

        return $summary;
    }

    /**
     * @return array{
     *     total_results: int|float|string,
     *     categories: array<string, array{count: int|float|string, percentage: int|float|string}>
     * }
     */
    private function requestSummary(string $academicYear, string $testId): array
    {
        $response = Http::timeout(self::TIMEOUT_SECONDS)
            ->withHeaders([
                'Authorization' => 'Bearer '.config('services.cisce.token'),
            ])->get(config('services.cisce.base_url').self::ENDPOINT_PATH, [
                'academic_year' => $academicYear,
                'test_id' => $testId,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('The national CWSN fitness API returned HTTP '.$response->status().'.');
        }

        $payload = $response->json();
        $summary = is_array($payload) ? ($payload['national'] ?? null) : null;

        if (
            ! is_array($payload)
            || (string) ($payload['test_id'] ?? '') !== $testId
            || ! is_array($summary)
            || ! is_numeric($summary['total_results'] ?? null)
            || ! is_array($summary['categories'] ?? null)
        ) {
            throw new UnexpectedValueException('The national CWSN fitness API returned an invalid response.');
        }

        foreach (['NI', 'AFZ', 'HFZ'] as $category) {
            $categorySummary = $summary['categories'][$category] ?? null;

            if (
                ! is_array($categorySummary)
                || ! is_numeric($categorySummary['count'] ?? null)
                || ! is_numeric($categorySummary['percentage'] ?? null)
            ) {
                throw new UnexpectedValueException('The national CWSN fitness API returned an invalid response.');
            }
        }

        return $summary;
    }
}
