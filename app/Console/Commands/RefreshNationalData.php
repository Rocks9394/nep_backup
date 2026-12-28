<?php

namespace App\Console\Commands;

use App\Services\CwsnFitnessNationalApi;
use App\Services\NationalFitnessDistributionApi;
use App\Services\NationalHealthDistributionApi;
use App\Services\Rankings\SchoolIndicatorTotals;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * NATIONAL DATA REFRESH (added 23-12-2026; was analytics:refresh-national-health): saves the national figures from
 * the CISCE site (activecisce.fitness365.me) so the analytics dashboard, its national comparison and (CHART LINES,
 * 23-12-2026) the national lines of its Fitness and CWSN charts read saved copies instead of waiting on the site:
 * - health: the national BMI distribution (one, not per year);
 * - fitness: the national L1–L7 distribution of all tests and of each of the 7 fitness tests, for the current and
 *   the previous academic year;
 * - CWSN: the national NI/AFZ/HFZ summary of all tests and of each of the 17 CWSN tests, for the same two years.
 * That is 53 requests. When the site fails, the last saved copies are kept, and after 3 failures in a row the rest
 * is skipped, so a run does not take minutes while the site is down. Scheduled every hour in routes/console.php;
 * run it once by hand after deploying.
 *
 * Example: php artisan analytics:refresh-national-data
 *   → Health: 1 of 1 saved.
 *     Fitness 2026-2027: 8 of 8 saved.
 *     CWSN 2026-2027: 17 of 18 saved, 1 with no results yet.  ...
 */
#[Signature('analytics:refresh-national-data')]
#[Description('Save the national health, fitness and CWSN figures (every test) from the CISCE site for the analytics dashboard')]
class RefreshNationalData extends Command
{
    /**
     * After this many failures in a row, the site is taken as unreachable and the rest of the run is skipped.
     */
    private const FAILURES_BEFORE_STOPPING = 3;

    /**
     * The fitness tests whose national lines the Fitness chart shows (skill_reports ids), as nationalFitness() allows.
     */
    private const FITNESS_TEST_IDS = [16, 17, 19, 20, 21, 22, 23];

    private int $failuresInARow = 0;

    /**
     * Refreshes each figure, prints one line per group and fails when any figure could not be refreshed.
     */
    public function handle(
        NationalHealthDistributionApi $healthApi,
        NationalFitnessDistributionApi $fitnessApi,
        CwsnFitnessNationalApi $cwsnApi
    ): int {
        $currentYear = SchoolIndicatorTotals::currentAcademicYear();
        $startYear = (int) substr($currentYear, 0, 4);
        $years = [$currentYear, ($startYear - 1).'-'.$startYear];
        $fitnessSkills = DB::table('skill_reports')->whereIn('id', self::FITNESS_TEST_IDS)->pluck('skill_name')->all();
        $cwsnTests = ['all', ...array_map('strval', CwsnFitnessNationalApi::TEST_IDS)];

        // Each group: label => list of refreshes, each returning its number of results, or null when it failed
        $groups = ['Health' => [fn (): ?int => $this->results($healthApi->refresh(), 'sample_size')]];

        foreach ($years as $year) {
            $groups['Fitness '.$year] = array_map(
                fn (?string $skill): callable => fn (): ?int => $this->results($fitnessApi->refresh($year, $skill), 'sample_size'),
                [null, ...$fitnessSkills]
            );
            $groups['CWSN '.$year] = array_map(
                fn (string $testId): callable => fn (): ?int => $this->results($cwsnApi->refresh($year, $testId), 'total_results'),
                $cwsnTests
            );
        }

        $anyFailed = false;

        foreach ($groups as $label => $refreshes) {
            $saved = $empty = $failed = $skipped = 0;

            foreach ($refreshes as $refresh) {
                if ($this->failuresInARow >= self::FAILURES_BEFORE_STOPPING) {
                    $skipped++;

                    continue;
                }

                $results = $refresh();
                $this->failuresInARow = $results === null ? $this->failuresInARow + 1 : 0;
                $results === null ? $failed++ : ($results > 0 ? $saved++ : $empty++);
            }

            $anyFailed = $anyFailed || $failed + $skipped > 0;
            $line = "{$label}: {$saved} of ".count($refreshes).' saved'
                .($empty > 0 ? ", {$empty} with no results yet" : '')
                .($failed > 0 ? ", {$failed} failed" : '')
                .($skipped > 0 ? ", {$skipped} skipped" : '').'.';
            $failed + $skipped > 0 ? $this->error($line) : $this->info($line);
        }

        if ($this->failuresInARow >= self::FAILURES_BEFORE_STOPPING) {
            $this->error('Stopped after '.self::FAILURES_BEFORE_STOPPING.' failures in a row: the site seems unreachable. The last saved copies are kept.');
        }

        return $anyFailed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * The number of results in a refreshed figure, or null when the refresh failed.
     *
     * @param  array<string, mixed>|null  $figure
     */
    private function results(?array $figure, string $key): ?int
    {
        return $figure === null ? null : (int) ($figure[$key] ?? 0);
    }
}
