<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class NationalHealthDistributionApi
{
    /**
     * Path of the API on the CISCE host; the host comes from services.cisce.base_url (CISCE_API_BASE_URL).
     */
    private const ENDPOINT_PATH = '/api/states-fitness-data';

    private const CACHE_KEY = 'analytics-dashboard.national-health-distribution';

    private const FAILURE_CACHE_KEY = 'analytics-dashboard.national-health-distribution.failed';

    /**
     * The cached distribution is fresh for an hour, then served stale for up to a day
     * while it is refreshed in the background after the response is sent.
     */
    private const CACHE_FRESH_SECONDS = 3600;

    private const CACHE_STALE_SECONDS = 86400;

    /**
     * After a failed request, skip the API for this long so every page load does not wait on it.
     */
    private const FAILURE_BACKOFF_SECONDS = 300;

    /**
     * The CISCE API can take more than 30 seconds to respond.
     */
    private const TIMEOUT_SECONDS = 60;

    private const CATEGORIES = ['UW', 'N', 'OW', 'OB'];

    /**
     * Fetch the national BMI distribution from the CISCE state fitness API.
     *
     * When the API fails or returns no usable data, an empty distribution is returned so the chart hides the curve.
     *
     * @return array{percentages: array<int, float>, sample_size: int}
     */
    public function fetchDistribution(): array
    {
        if (Cache::has(self::FAILURE_CACHE_KEY)) {
            return $this->emptyDistribution();
        }

        try {
            return Cache::flexible(
                self::CACHE_KEY,
                [self::CACHE_FRESH_SECONDS, self::CACHE_STALE_SECONDS],
                fn (): array => $this->requestDistribution()
            );
        } catch (Throwable $exception) {
            Log::warning('National health distribution API failed.', ['error' => $exception->getMessage()]);
            Cache::put(self::FAILURE_CACHE_KEY, true, self::FAILURE_BACKOFF_SECONDS);

            return $this->emptyDistribution();
        }
    }

    /**
     * @return array{percentages: array<int, float>, sample_size: int}
     *
     * @throws RuntimeException
     */
    private function requestDistribution(): array
    {
        $response = Http::timeout(self::TIMEOUT_SECONDS)
            ->withOptions(['verify' => false])
            ->withHeaders(['Authorization' => 'Bearer '.config('services.cisce.token')])
            ->get(config('services.cisce.base_url').self::ENDPOINT_PATH);

        if (! $response->successful()) {
            throw new RuntimeException('The API returned HTTP '.$response->status().'.');
        }

        $payload = $response->json();
        $stateRows = is_array($payload) ? ($payload['stateData'] ?? $payload['data']['stateData'] ?? null) : null;

        if (! is_array($stateRows)) {
            throw new RuntimeException('The API response has no stateData.');
        }

        $distribution = $this->summarize($stateRows);

        if ($distribution['sample_size'] === 0) {
            throw new RuntimeException('The API response has no BMI results.');
        }

        return $distribution;
    }

    /**
     * @param  array<int, mixed>  $stateRows
     * @return array{percentages: array<int, float>, sample_size: int}
     */
    private function summarize(array $stateRows): array
    {
        $categoryCounts = array_fill_keys(self::CATEGORIES, 0);

        foreach ($stateRows as $stateRow) {
            if (! is_array($stateRow)) {
                continue;
            }

            foreach (self::CATEGORIES as $category) {
                $count = $stateRow[$category] ?? 0;
                $categoryCounts[$category] += is_numeric($count) ? max(0, (int) $count) : 0;
            }
        }

        $sampleSize = array_sum($categoryCounts);

        if ($sampleSize === 0) {
            return $this->emptyDistribution();
        }

        return [
            'percentages' => array_map(
                fn (string $category): float => round(($categoryCounts[$category] / $sampleSize) * 100, 1),
                self::CATEGORIES
            ),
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
