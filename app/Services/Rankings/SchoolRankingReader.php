<?php

namespace App\Services\Rankings;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Reads the saved school rankings and the combined national rates for the dashboard.
 */
class SchoolRankingReader
{
    /**
     * When the rankings of the academic year were last built successfully, or null when they never were.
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

    private function nullableInt(mixed $value): ?int
    {
        return $value === null ? null : (int) $value;
    }
}
