<?php

namespace App\Services\Rankings;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * STAGE 3 of the school rankings: saves a site's per-school totals for an academic year in school_indicator_totals,
 * replacing that site's previous ones.
 *
 * The table holds one row per school per academic year, with a "source" column (goforfit or cisce) and
 * positive/total columns per indicator, e.g.:
 *   2026-2027 | goforfit | 132905 | Navy Children School | North India | NI-I | health 160/528 | fitness 420/1666 | cwsn 0/0
 */
class SchoolIndicatorTotalsStore
{
    /**
     * Deletes the year's rows of one source and inserts the new ones, in one transaction, and returns how many were saved.
     *
     * Because it all happens in one transaction, the table never shows half of the old and half of the new totals,
     * and saving GoForFit's totals never touches CISCE's rows (or the other way round).
     *
     * Example: replace('2026-2027', 'goforfit', $totals, now()) → deletes the 2026-2027 goforfit rows,
     *          inserts one row per school (500 per insert), returns e.g. 1100.
     *
     * @param  string  $source  goforfit or cisce
     * @param  CarbonInterface  $generatedAt  when the totals were counted (saved in generated_at)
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
