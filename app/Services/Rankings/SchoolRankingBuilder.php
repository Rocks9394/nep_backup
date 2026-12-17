<?php

namespace App\Services\Rankings;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Builds the school rankings of an academic year over the combined GoForFit and CISCE totals.
 * This is the class that runs every stage, in order; it is started by `php artisan rankings:build` (03:00 IST).
 *
 * 1. Counts this site's own results (SchoolIndicatorTotals, stage 1).
 * 2. Fetches every page of CISCE's totals (CisceSchoolIndicatorTotalsApi, stage 2); if that fails, nothing changes.
 * 3. Saves both sites' totals in school_indicator_totals (SchoolIndicatorTotalsStore, stage 3).
 * 4. Ranks all schools of both sites (SchoolRankingCalculator, stage 4) and replaces the year's rows in
 *    school_indicator_rankings in one transaction.
 * A school code found on both sites keeps GoForFit's counts; the CISCE copy is skipped and logged.
 * Every run is logged in ranking_sync_runs (running → succeeded or failed, with the error).
 * The dashboard reads the result through SchoolRankingReader.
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
     * Runs a full build of one academic year and returns what happened.
     *
     * Steps:
     * 1. Log a "running" row in ranking_sync_runs.
     * 2. Stop unless RANKINGS_SOURCE is goforfit: only GoForFit combines both sites.
     * 3. Count GoForFit's schools, then fetch CISCE's schools; drop CISCE schools whose code GoForFit also has.
     * 4. Save both lists in school_indicator_totals, then rank everything and save school_indicator_rankings.
     * 5. Mark the run "succeeded" with the school counts.
     * On any error the run is marked "failed" with the message, the error is reported to the log, and the
     * dashboard keeps showing the last successful build.
     *
     * Example result: ['status' => 'succeeded', 'goforfit_schools' => 1100, 'cisce_schools' => 1850,
     *                  'skipped_cisce_codes' => ['132905'], 'ranked_rows' => 7200, 'error' => null, ...]
     *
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
     * Codes are compared trimmed and in upper case. Returns [the CISCE schools kept, the codes dropped].
     *
     * Example: CISCE sends 132905 and 400123; GoForFit has 132905 → kept [400123], dropped ['132905'].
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
     * Writes a warning in storage/logs/laravel.log listing the school codes found on both sites.
     *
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

    /**
     * Ranks every school of the year and replaces the year's rows in school_indicator_rankings; returns the row count.
     *
     * Reads all of the year's school_indicator_totals rows (both sources), ranks them with SchoolRankingCalculator,
     * then deletes the year's old rankings and inserts the new ones (500 per insert) in one transaction,
     * so the dashboard sees either the old or the new rankings, never a mix.
     *
     * Example: 2,950 schools with up to 3 indicators each → about 7,200 rows saved.
     */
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
