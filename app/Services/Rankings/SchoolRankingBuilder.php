<?php

namespace App\Services\Rankings;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Builds the school rankings of an academic year over the combined GoForFit and CISCE totals.
 *
 * 1. Counts this site's own results and saves them.
 * 2. Fetches every page of CISCE's totals and saves them; if that fails, nothing else changes.
 * 3. Ranks all schools of both sites and replaces the year's rankings in one transaction.
 * A school code found on both sites keeps GoForFit's counts; the CISCE copy is skipped and logged.
 * Every run is logged in ranking_sync_runs.
 */
class SchoolRankingBuilder
{
    public function __construct(
        private SchoolIndicatorTotals $totals,
        private SchoolIndicatorTotalsStore $store,
        private CisceSchoolIndicatorTotalsApi $cisceApi,
        private SchoolRankingCalculator $calculator,
    ) {}

    /**
     * @return array{run_id: int, status: string, goforfit_schools: int, cisce_schools: int, skipped_cisce_codes: list<string>, ranked_rows: int, error: ?string}
     */
    public function build(string $academicYear): array
    {
        $runId = DB::table('ranking_sync_runs')->insertGetId([
            'academic_year' => $academicYear,
            'status' => 'running',
            'started_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $result = ['run_id' => $runId, 'status' => 'failed', 'goforfit_schools' => 0, 'cisce_schools' => 0, 'skipped_cisce_codes' => [], 'ranked_rows' => 0, 'error' => null];

        try {
            $ownSource = (string) config('services.rankings.source');

            if ($ownSource !== 'goforfit') {
                throw new RuntimeException('Rankings are built on GoForFit only: set RANKINGS_SOURCE=goforfit (and rebuild the config cache).');
            }

            $ownTotals = $this->totals->forAcademicYear($academicYear);
            $cisceTotals = $this->cisceApi->fetchAll($academicYear);
            [$cisceSchools, $result['skipped_cisce_codes']] = $this->withoutOwnSchools($cisceTotals['schools'], $ownTotals);

            $result['goforfit_schools'] = $this->store->replace($academicYear, $ownSource, $ownTotals, now());
            $result['cisce_schools'] = $this->store->replace($academicYear, 'cisce', $cisceSchools, $cisceTotals['generated_at']);

            $result['ranked_rows'] = $this->replaceRankings($academicYear);
            $result['status'] = 'succeeded';

            DB::table('ranking_sync_runs')->where('id', $runId)->update([
                'status' => 'succeeded',
                'goforfit_schools' => $result['goforfit_schools'],
                'cisce_schools' => $result['cisce_schools'],
                'cisce_generated_at' => $cisceTotals['generated_at'],
                'finished_at' => now(),
                'updated_at' => now(),
            ]);

            $this->warnAboutSkippedCodes($academicYear, $result['skipped_cisce_codes']);
        } catch (Throwable $exception) {
            $result['error'] = $exception->getMessage();

            DB::table('ranking_sync_runs')->where('id', $runId)->update([
                'status' => 'failed',
                'goforfit_schools' => $result['goforfit_schools'],
                'error' => mb_substr($exception->getMessage(), 0, 2000),
                'finished_at' => now(),
                'updated_at' => now(),
            ]);

            report($exception);
        }

        return $result;
    }

    /**
     * Drop CISCE schools whose code GoForFit also has, so no school is ranked twice.
     *
     * @param  array<int, array<string, mixed>>  $cisceSchools
     * @param  array<int, array<string, mixed>>  $ownSchools
     * @return array{0: list<array<string, mixed>>, 1: list<string>}
     */
    private function withoutOwnSchools(array $cisceSchools, array $ownSchools): array
    {
        $ownCodes = array_flip(array_map(fn (array $school): string => mb_strtoupper(trim((string) $school['school_code'])), $ownSchools));
        $kept = [];
        $skipped = [];

        foreach ($cisceSchools as $school) {
            $code = mb_strtoupper(trim((string) $school['school_code']));

            if (isset($ownCodes[$code])) {
                $skipped[] = (string) $school['school_code'];

                continue;
            }

            $kept[] = $school;
        }

        return [$kept, $skipped];
    }

    /**
     * Best effort: a log that cannot be written must not undo a finished build.
     *
     * @param  list<string>  $skippedCodes
     */
    private function warnAboutSkippedCodes(string $academicYear, array $skippedCodes): void
    {
        if ($skippedCodes === []) {
            return;
        }

        try {
            Log::warning('School rankings: school codes found on both GoForFit and CISCE; GoForFit counts kept.', [
                'academic_year' => $academicYear,
                'school_codes' => $skippedCodes,
            ]);
        } catch (Throwable) {
            // The command output still lists the skipped codes.
        }
    }

    private function replaceRankings(string $academicYear): int
    {
        $schools = DB::table('school_indicator_totals')
            ->where('academic_year', $academicYear)
            ->get()
            ->map(function (object $row): array {
                $school = [
                    'school_code' => $row->school_code,
                    'source' => $row->source,
                    'region' => $row->region,
                    'zone' => $row->zone,
                ];

                foreach (SchoolIndicatorTotals::INDICATORS as $indicator) {
                    $school[$indicator] = ['positive' => (int) $row->{$indicator.'_positive'}, 'total' => (int) $row->{$indicator.'_total'}];
                }

                return $school;
            });
        $now = now();
        $rows = array_map(fn (array $ranking): array => $ranking + [
            'academic_year' => $academicYear,
            'computed_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ], $this->calculator->rank($schools, SchoolRankingCalculator::minimumResultsFromConfig()));

        DB::transaction(function () use ($academicYear, $rows): void {
            DB::table('school_indicator_rankings')->where('academic_year', $academicYear)->delete();

            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('school_indicator_rankings')->insert($chunk);
            }
        });

        return count($rows);
    }
}
