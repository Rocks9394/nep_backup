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
