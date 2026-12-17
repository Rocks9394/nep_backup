<?php

namespace App\Services\Rankings;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * STAGE 5 of the school rankings: reads the saved school rankings and the combined national rates for the dashboard.
 * Used by AnalyticsDashboardController::nationalComparison(); it only reads, it never calculates ranks.
 */
class SchoolRankingReader
{
    /**
     * When the rankings of the academic year were last built successfully, or null when they never were.
     *
     * Shown on the dashboard as "ranked_at". Null means there are no rankings yet, so the dashboard falls back
     * to the national rates from the CISCE APIs and shows no ranks.
     * Example: "2026-12-14 10:57:41" → that time; no succeeded run for 2026-2027 → null.
     */
    public function lastUpdatedAt(string $academicYear): ?CarbonImmutable
    {
        $finishedAt = DB::table('ranking_sync_runs')
            ->where('academic_year', $academicYear)
            ->where('status', 'succeeded')
            ->max('finished_at');

        return $finishedAt === null ? null : CarbonImmutable::parse($finishedAt);
    }

    /**
     * The share of positive results over every GoForFit and CISCE school, per indicator; null for an indicator without results.
     *
     * It adds up the positive and total results of all schools (including schools below the minimum results),
     * so it is a weighted rate, not an average of the schools' percentages. "schools" counts schools with results.
     *
     * Example (health): 145,715 positive ÷ 459,268 results × 100 = 31.7%, over 913 schools
     *                   → ['percentage' => 31.7, 'positive' => 145715, 'sample_size' => 459268, 'schools' => 913].
     *
     * @return array<string, array{percentage: float, positive: int, sample_size: int, schools: int}|null>
     */
    public function combinedNationalRates(string $academicYear): array
    {
        $sums = array_map(
            fn (string $indicator): string => "COALESCE(SUM({$indicator}_positive), 0) as {$indicator}_positive, COALESCE(SUM({$indicator}_total), 0) as {$indicator}_total, SUM(CASE WHEN {$indicator}_total > 0 THEN 1 ELSE 0 END) as {$indicator}_schools",
            SchoolIndicatorTotals::INDICATORS
        );
        $totals = DB::table('school_indicator_totals')
            ->where('academic_year', $academicYear)
            ->selectRaw(implode(', ', $sums))
            ->first();
        $rates = [];

        foreach (SchoolIndicatorTotals::INDICATORS as $indicator) {
            $total = (int) ($totals->{$indicator.'_total'} ?? 0);
            $rates[$indicator] = $total > 0
                ? [
                    'percentage' => round(((int) $totals->{$indicator.'_positive'} / $total) * 100, 1),
                    'positive' => (int) $totals->{$indicator.'_positive'},
                    'sample_size' => $total,
                    'schools' => (int) $totals->{$indicator.'_schools'},
                ]
                : null;
        }

        return $rates;
    }

    /**
     * The school's saved rate and ranks per indicator; an indicator the school has no results for is left out.
     *
     * A null rank means the school has fewer results than the minimum (or no region/zone for that scope).
     *
     * Example (school 132905, which has no CWSN fitness results, so there is no cwsn_fitness key):
     *   ['health' => ['percentage' => 30.3, 'results' => 528,
     *                 'national' => ['rank' => 483, 'total_schools' => 723],
     *                 'regional' => ['name' => 'North India', 'rank' => 56, 'total_schools' => 78],
     *                 'zonal'    => ['name' => 'NI-I', 'rank' => 3, 'total_schools' => 7]],
     *    'fitness' => [...]]
     *
     * @return array<string, array{percentage: float, results: int, national: array{rank: ?int, total_schools: int}, regional: array{name: ?string, rank: ?int, total_schools: int}, zonal: array{name: ?string, rank: ?int, total_schools: int}}>
     */
    public function schoolRankings(string $academicYear, string $schoolCode): array
    {
        return DB::table('school_indicator_rankings')
            ->where('academic_year', $academicYear)
            ->where('school_code', $schoolCode)
            ->get()
            ->mapWithKeys(fn (object $ranking): array => [
                $ranking->indicator => [
                    'percentage' => (float) $ranking->percentage,
                    'results' => (int) $ranking->total,
                    'national' => ['rank' => $this->nullableInt($ranking->national_rank), 'total_schools' => (int) $ranking->national_total],
                    'regional' => ['name' => $ranking->regional_name, 'rank' => $this->nullableInt($ranking->regional_rank), 'total_schools' => (int) $ranking->regional_total],
                    'zonal' => ['name' => $ranking->zonal_name, 'rank' => $this->nullableInt($ranking->zonal_rank), 'total_schools' => (int) $ranking->zonal_total],
                ],
            ])
            ->all();
    }

    /**
     * A database value as a whole number, keeping null. Example: "483" → 483; null → null.
     */
    private function nullableInt(mixed $value): ?int
    {
        return $value === null ? null : (int) $value;
    }
}
