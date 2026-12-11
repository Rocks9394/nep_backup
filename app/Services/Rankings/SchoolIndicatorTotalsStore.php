<?php

namespace App\Services\Rankings;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Saves a site's per-school totals for an academic year in school_indicator_totals, replacing that site's previous ones.
 */
class SchoolIndicatorTotalsStore
{
    /**
     * @param  iterable<array{school_code: string, school_name?: ?string, state?: ?string, district?: ?string, region?: ?string, zone?: ?string, health: array{positive: int, total: int}, fitness: array{positive: int, total: int}, cwsn_fitness: array{positive: int, total: int}}>  $schools
     */
    public function replace(string $academicYear, string $source, iterable $schools, CarbonInterface $generatedAt): int
    {
        $now = now();
        $rows = [];

        foreach ($schools as $school) {
            $row = [
                'academic_year' => $academicYear,
                'source' => $source,
                'school_code' => $school['school_code'],
                'school_name' => $school['school_name'] ?? null,
                'state' => $school['state'] ?? null,
                'district' => $school['district'] ?? null,
                'region' => $school['region'] ?? null,
                'zone' => $school['zone'] ?? null,
                'generated_at' => $generatedAt,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            foreach (SchoolIndicatorTotals::INDICATORS as $indicator) {
                $row[$indicator.'_positive'] = $school[$indicator]['positive'];
                $row[$indicator.'_total'] = $school[$indicator]['total'];
            }

            $rows[] = $row;
        }

        DB::transaction(function () use ($academicYear, $source, $rows): void {
            DB::table('school_indicator_totals')
                ->where('academic_year', $academicYear)
                ->where('source', $source)
                ->delete();

            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('school_indicator_totals')->insert($chunk);
            }
        });

        return count($rows);
    }
}
