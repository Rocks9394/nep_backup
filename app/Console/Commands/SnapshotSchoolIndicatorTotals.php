<?php

namespace App\Console\Commands;

use App\Services\Rankings\SchoolIndicatorTotals;
use App\Services\Rankings\SchoolIndicatorTotalsStore;
use Illuminate\Console\Command;

class SnapshotSchoolIndicatorTotals extends Command
{
    /**
     * @var string
     */
    protected $signature = 'rankings:snapshot
        {academic_year? : The academic year, e.g. 2026-2027; the current one when left out}
        {--previous : Save the previous academic year instead of the current one}';

    /**
     * @var string
     */
    protected $description = "Save this site's per-school ranking totals, which the school-indicator-totals API serves";

    /**
     * Counts this site's schools (SchoolIndicatorTotals) and saves them in school_indicator_totals with this
     * site's source (RANKINGS_SOURCE), replacing the previous snapshot of that year.
     *
     * Its main use is on CISCE: CISCE runs it so that its /api/school-indicator-totals has totals to serve when
     * GoForFit's rankings:build fetches them. On GoForFit it isn't needed, because rankings:build counts GoForFit itself.
     * Note: it is not in this codebase's schedule (routes/console.php), so the CISCE server needs its own
     * scheduled run (before GoForFit's 03:00 build), or CISCE's totals are only as fresh as the last manual run.
     *
     * Examples:
     *   php artisan rankings:snapshot                → current academic year
     *   php artisan rankings:snapshot 2025-2026      → that year
     *   php artisan rankings:snapshot --previous     → the year before the current one
     */
    public function handle(SchoolIndicatorTotals $totals, SchoolIndicatorTotalsStore $store): int
    {
        $academicYear = $this->argument('academic_year') ?? SchoolIndicatorTotals::currentAcademicYear();

        if ($this->option('previous') && preg_match('/^(\d{4})-\d{4}$/', $academicYear, $matches)) {
            $academicYear = ((int) $matches[1] - 1).'-'.$matches[1];
        }

        if (! preg_match('/^\d{4}-\d{4}$/', $academicYear)) {
            $this->error('The academic year must look like 2026-2027.');

            return self::INVALID;
        }

        $source = (string) config('services.rankings.source');

        if (! in_array($source, ['goforfit', 'cisce'], true)) {
            $this->error('Set RANKINGS_SOURCE to goforfit or cisce (and rebuild the config cache).');

            return self::FAILURE;
        }

        $schools = $store->replace($academicYear, $source, $totals->forAcademicYear($academicYear), now());
        $this->info("Saved {$source} totals of {$schools} schools for {$academicYear}.");

        return self::SUCCESS;
    }
}
