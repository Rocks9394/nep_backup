<?php

namespace App\Console\Commands;

use App\Services\Rankings\SchoolIndicatorTotals;
use App\Services\Rankings\SchoolRankingBuilder;
use Illuminate\Console\Command;

class BuildSchoolRankings extends Command
{
    /**
     * @var string
     */
    protected $signature = 'rankings:build
        {academic_year? : The academic year, e.g. 2026-2027; the current one when left out}
        {--previous : Build the previous academic year instead of the current one}';

    /**
     * @var string
     */
    protected $description = 'Rank all schools over the combined GoForFit and CISCE results of an academic year';

    /**
     * Builds the rankings of one academic year (runs on GoForFit; scheduled in routes/console.php).
     *
     * Schedule: every day at 03:00 IST for the current year, and at 03:30 IST in April and May for the
     * previous year too (while late results of the finished year still come in).
     *
     * Examples:
     *   php artisan rankings:build                   → current academic year (e.g. 2026-2027)
     *   php artisan rankings:build 2025-2026         → that year
     *   php artisan rankings:build --previous        → the year before the current one
     *
     * Prints the number of GoForFit and CISCE schools ranked, warns about school codes found on both sites,
     * and exits with an error (and the reason) when the build fails; see also the ranking_sync_runs table.
     */
    public function handle(SchoolRankingBuilder $builder): int
    {
        $academicYear = $this->argument('academic_year') ?? SchoolIndicatorTotals::currentAcademicYear();

        if ($this->option('previous')) {
            [$startYear] = explode('-', $academicYear);
            $academicYear = ((int) $startYear - 1).'-'.(int) $startYear;
        }

        if (! preg_match('/^\d{4}-\d{4}$/', $academicYear)) {
            $this->error('The academic year must look like 2026-2027.');

            return self::INVALID;
        }

        $result = $builder->build($academicYear);

        if ($result['status'] !== 'succeeded') {
            $this->error("Rankings for {$academicYear} were not rebuilt: {$result['error']}");

            return self::FAILURE;
        }

        if ($result['skipped_cisce_codes'] !== []) {
            $this->warn('Skipped the CISCE copy of school codes also on GoForFit (GoForFit counts kept): '.implode(', ', $result['skipped_cisce_codes']));
        }

        $this->info("Ranked {$academicYear}: {$result['goforfit_schools']} GoForFit and {$result['cisce_schools']} CISCE schools ({$result['ranked_rows']} indicator rows).");

        return self::SUCCESS;
    }
}
