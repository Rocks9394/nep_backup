<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use UnexpectedValueException;

class CwsnFitnessNationalApi
{
    private const ENDPOINT = 'https://active.cisce.org/api/national-cwsn-fitness-data';

    /**
     * @return array{
     *     total_results: int|float|string,
     *     categories: array<string, array{count: int|float|string, percentage: int|float|string}>
     * }
     */
    public function fetchSummary(string $academicYear, string $testId): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer '.env('CISCE_Bearer_TOKEN'),
        ])->get(self::ENDPOINT, [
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
