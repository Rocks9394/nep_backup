<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class NationalFitnessDistributionApi
{
    /**
     * Path of the API on the CISCE host; the host comes from services.cisce.base_url (CISCE_API_BASE_URL).
     */
    private const ENDPOINT_PATH = '/api/national-fitness-data';

    private const CACHE_KEY_PREFIX = 'analytics-dashboard.national-fitness-distribution.';

    /**
     * NATIONAL DATA REFRESH (added 23-12-2026): the distribution of a year and test (all tests, or one skill since the
     * CHART LINES change) saved by refresh() (the hourly analytics:refresh-national-data command), kept until the next
     * successful refresh of that year and test replaces it.
     */
    private const SAVED_CACHE_KEY_PREFIX = 'analytics-dashboard.national-fitness-distribution.saved.';

    /**
     * The cached distribution is fresh for an hour, then served stale for up to a day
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

    private const LEVELS = ['L1', 'L2', 'L3', 'L4', 'L5', 'L6', 'L7'];

    /**
     * Fetch the national L1–L7 fitness distribution for an academic year, optionally for one skill.
     *
     * When the API fails, an empty distribution is returned so the chart hides the national line.
     *
     * @return array{percentages: array<int, float>, sample_size: int}
     */
    public function fetchDistribution(string $academicYear, ?string $skill = null): array
    {
        $skill = filled($skill) ? $skill : null;
        $cacheKey = self::CACHE_KEY_PREFIX.sha1($academicYear.'|'.($skill ?? ''));
        $failureCacheKey = $cacheKey.'.failed';

        if (Cache::has($failureCacheKey)) {
            return $this->emptyDistribution();
        }

        try {
            return Cache::flexible(
                $cacheKey,
                [self::CACHE_FRESH_SECONDS, self::CACHE_STALE_SECONDS],
                fn (): array => $this->requestDistribution($academicYear, $skill)
            );
        } catch (Throwable $exception) {
            Log::warning('National fitness distribution API failed.', [
                'academic_year' => $academicYear,
                'skill' => $skill,
                'error' => $exception->getMessage(),
            ]);
            Cache::put($failureCacheKey, true, self::FAILURE_BACKOFF_SECONDS);

            return $this->emptyDistribution();
        }
    }

    /**
     * NATIONAL DATA REFRESH (added 23-12-2026): the national L1–L7 distribution of a year, for all tests or (CHART
     * LINES, 23-12-2026) one skill such as "Push Ups", read from what is already saved; it never contacts the site.
     * Uses the copy saved by refresh(), else the copy fetchDistribution() cached earlier, else an empty distribution
     * (the national comparison then shows the figure as unavailable, and the Fitness chart hides its national line).
     *
     * @return array{percentages: array<int, float>, sample_size: int}
     */
    public function cachedDistribution(string $academicYear, ?string $skill = null): array
    {
        $key = sha1($academicYear.'|'.(filled($skill) ? $skill : ''));

        foreach ([self::SAVED_CACHE_KEY_PREFIX.$key, self::CACHE_KEY_PREFIX.$key] as $cacheKey) {
            $distribution = Cache::get($cacheKey);

            if (is_array($distribution) && ($distribution['sample_size'] ?? 0) > 0) {
                return $distribution;
            }
        }

        return $this->emptyDistribution();
    }

    /**
     * NATIONAL DATA REFRESH (added 23-12-2026): asks the site for a year's distribution, for all tests or (CHART LINES,
     * 23-12-2026) one skill, and saves it for cachedDistribution(). Returns it (sample_size 0 when the site has no
     * results for it, which is not saved), or null when the site fails; the last saved copy is then kept.
     *
     * @return array{percentages: array<int, float>, sample_size: int}|null
     */
    public function refresh(string $academicYear, ?string $skill = null): ?array
    {
        $skill = filled($skill) ? $skill : null;

        try {
            $distribution = $this->requestDistribution($academicYear, $skill);
        } catch (Throwable $exception) {
            Log::warning('National fitness distribution refresh failed; the last saved copy is kept.', [
                'academic_year' => $academicYear,
                'skill' => $skill,
                'error' => $exception->getMessage(),
            ]);

            return null;
        }

        if ($distribution['sample_size'] > 0) {
            Cache::forever(self::SAVED_CACHE_KEY_PREFIX.sha1($academicYear.'|'.($skill ?? '')), $distribution);
        }

        return $distribution;
    }

    /**
     * @return array{percentages: array<int, float>, sample_size: int}
     *
     * @throws RuntimeException
     */
    private function requestDistribution(string $academicYear, ?string $skill): array
    {
        $query = ['academic_year' => $academicYear];

        if ($skill !== null) {
            $query['skill'] = $skill;
        }

        $response = Http::timeout(self::TIMEOUT_SECONDS)
            ->withOptions(['verify' => false])
            ->withHeaders(['Authorization' => 'Bearer '.config('services.cisce.token')])
            ->get(config('services.cisce.base_url').self::ENDPOINT_PATH, $query);

        if (! $response->successful()) {
            throw new RuntimeException('The API returned HTTP '.$response->status().'.');
        }

        $payload = $response->json();

        if (
            ! is_array($payload)
            || ($payload['academic_year'] ?? null) !== $academicYear
            || (filled($payload['skill'] ?? null) ? $payload['skill'] : null) !== $skill
            || ! is_numeric($payload['total_results'] ?? null)
            || ! is_array($payload['levels'] ?? null)
        ) {
            throw new RuntimeException('The API returned an invalid response.');
        }

        $sampleSize = (int) $payload['total_results'];

        if ($sampleSize <= 0) {
            return $this->emptyDistribution();
        }

        $percentages = [];

        foreach (self::LEVELS as $level) {
            $percentage = $payload['levels'][$level]['percentage'] ?? null;

            if (! is_numeric($percentage)) {
                throw new RuntimeException('The API response has no percentage for '.$level.'.');
            }

            $percentages[] = round((float) $percentage, 1);
        }

        return [
            'percentages' => $percentages,
            'sample_size' => $sampleSize,
        ];
    }

    /**
     * @return array{percentages: array<int, float>, sample_size: int}
     */
    private function emptyDistribution(): array
    {
        return [
            'percentages' => [],
            'sample_size' => 0,
        ];
    }
}
