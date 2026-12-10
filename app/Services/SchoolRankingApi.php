<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * National, regional and zonal ranks of a school from the CISCE school ranking API.
 *
 * The endpoint is switched on with services.cisce.school_rankings_enabled once CISCE publishes it;
 * until then, and whenever the API fails, no ranks are returned and the dashboard shows the national comparison only.
 */
class SchoolRankingApi
{
    public const INDICATORS = ['health', 'fitness', 'cwsn_fitness'];

    public const SCOPES = ['national', 'regional', 'zonal'];

    private const ENDPOINT = 'https://active.cisce.org/api/school-rankings';

    private const CACHE_KEY_PREFIX = 'analytics-dashboard.school-rankings.';

    /**
     * Ranks are fresh for an hour, then served stale for up to a day while they are refreshed in the background.
     */
    private const CACHE_FRESH_SECONDS = 3600;

    private const CACHE_STALE_SECONDS = 86400;

    /**
     * After a failed request, skip the API for this long so every request does not wait on it.
     */
    private const FAILURE_BACKOFF_SECONDS = 300;

    private const TIMEOUT_SECONDS = 60;

    /**
     * @return array<string, array{percentage: ?float, results: int, national: array{rank: ?int, total_schools: int}, regional: array{rank: ?int, total_schools: int}, zonal: array{rank: ?int, total_schools: int}}>|null
     */
    public function fetchRankings(string $schoolCode, string $academicYear): ?array
    {
        if (! config('services.cisce.school_rankings_enabled') || trim($schoolCode) === '') {
            return null;
        }

        $cacheKey = self::CACHE_KEY_PREFIX.sha1($schoolCode.'|'.$academicYear);
        $failureCacheKey = $cacheKey.'.failed';

        if (Cache::has($failureCacheKey)) {
            return null;
        }

        try {
            return Cache::flexible(
                $cacheKey,
                [self::CACHE_FRESH_SECONDS, self::CACHE_STALE_SECONDS],
                fn (): array => $this->requestRankings($schoolCode, $academicYear)
            );
        } catch (Throwable $exception) {
            Log::warning('School ranking API failed.', [
                'academic_year' => $academicYear,
                'error' => $exception->getMessage(),
            ]);
            Cache::put($failureCacheKey, true, self::FAILURE_BACKOFF_SECONDS);

            return null;
        }
    }

    /**
     * @return array<string, array{percentage: ?float, results: int, national: array{rank: ?int, total_schools: int}, regional: array{rank: ?int, total_schools: int}, zonal: array{rank: ?int, total_schools: int}}>
     *
     * @throws RuntimeException
     */
    private function requestRankings(string $schoolCode, string $academicYear): array
    {
        $response = Http::timeout(self::TIMEOUT_SECONDS)
            ->withOptions(['verify' => false])
            ->withHeaders(['Authorization' => 'Bearer '.config('services.cisce.token')])
            ->get(self::ENDPOINT, [
                'academic_year' => $academicYear,
                'school_code' => $schoolCode,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('The API returned HTTP '.$response->status().'.');
        }

        $payload = $response->json();

        if (
            ! is_array($payload)
            || ($payload['academic_year'] ?? null) !== $academicYear
            || (string) ($payload['school_code'] ?? '') !== $schoolCode
            || ! is_array($payload['indicators'] ?? null)
        ) {
            throw new RuntimeException('The API returned an invalid response.');
        }

        $rankings = [];

        foreach (self::INDICATORS as $indicator) {
            $indicatorRanking = $payload['indicators'][$indicator] ?? null;

            if (! is_array($indicatorRanking)) {
                throw new RuntimeException('The API response has no '.$indicator.' ranking.');
            }

            $rankings[$indicator] = [
                'percentage' => is_numeric($indicatorRanking['percentage'] ?? null) ? round((float) $indicatorRanking['percentage'], 1) : null,
                'results' => is_numeric($indicatorRanking['results'] ?? null) ? (int) $indicatorRanking['results'] : 0,
            ];

            foreach (self::SCOPES as $scope) {
                $scopeRanking = $indicatorRanking[$scope] ?? null;

                if (! is_array($scopeRanking) || ! is_numeric($scopeRanking['total_schools'] ?? null)) {
                    throw new RuntimeException('The API response has no '.$scope.' '.$indicator.' ranking.');
                }

                $rank = $scopeRanking['rank'] ?? null;
                $totalSchools = (int) $scopeRanking['total_schools'];

                if ($rank !== null && (! is_numeric($rank) || (int) $rank < 1 || (int) $rank > $totalSchools)) {
                    throw new RuntimeException('The API response has an invalid '.$scope.' '.$indicator.' rank.');
                }

                $rankings[$indicator][$scope] = [
                    'rank' => $rank === null ? null : (int) $rank,
                    'total_schools' => $totalSchools,
                ];
            }
        }

        return $rankings;
    }
}
