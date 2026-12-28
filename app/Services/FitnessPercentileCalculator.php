<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * TOP PERFORMERS (added 21-12-2026): turns one fitness test result into an estimated percentile.
 *
 * Each level is a percentile band, as the fitness report cards print it (L1 under the 20th percentile,
 * L2 from the 20th, L3 from the 40th, L4 from the 60th, L5 from the 70th, L6 from the 80th and L7 from
 * the 90th). The `fitness_benchmarks` table holds each level's score range for every test, age and
 * gender. A result's place inside its level's range sets its percentile inside that level's band:
 *
 *     position   = (score − weakest end) ÷ (best end − weakest end)      (0 at the weakest end, 1 at the best)
 *     percentile = band start + position × band width
 *
 * Example: a 9-year-old girl runs the 50m dash in 10.43 sec, which is L4 (10.79 → 10.40 sec, band 60–70):
 * (10.43 − 10.79) ÷ (10.40 − 10.79) = 0.92, so 60 + 0.92 × 10 = 69.2.
 *
 * The level saved on the result decides the band, because some benchmark ranges overlap. Results below
 * L1 (L0) count as 0 and scores past the best end of L7 as 100.
 */
class FitnessPercentileCalculator
{
    /**
     * Percentile band of each level: [start, end].
     *
     * @var array<string, array{0: int, 1: int}>
     */
    public const LEVEL_BANDS = [
        'L1' => [0, 20],
        'L2' => [20, 40],
        'L3' => [40, 60],
        'L4' => [60, 70],
        'L5' => [70, 80],
        'L6' => [80, 90],
        'L7' => [90, 100],
    ];

    /**
     * Results store the `skill_reports` id of a test, while `fitness_benchmarks` uses its `TestTypeMaster` id.
     *
     * @var array<int, int>
     */
    public const BENCHMARK_TEST_IDS = [
        16 => 59,   // Plate tapping
        17 => 60,   // Flamingo balance
        19 => 54,   // 50m dash
        20 => 19,   // 600m run/walk
        21 => 55,   // Partial curl-up (30 sec)
        22 => 8,    // Sit and reach
        23 => 1011, // Push-ups
    ];

    /**
     * Tests where a lower score is better: times, and falls in the flamingo balance test.
     *
     * @var array<int, int>
     */
    private const LOWER_IS_BETTER_TESTS = [16, 17, 19, 20];

    /**
     * Flamingo balance scores that are codes, not a number of falls, so they get no percentile.
     *
     * @var array<int, float>
     */
    private const FLAMINGO_SCORE_CODES = [1000.0, 1001.0, 1002.0];

    /**
     * @param  array<string, object>  $benchmarks  `fitness_benchmarks` rows keyed by "benchmark test id|age|Boys or Girls"
     */
    public function __construct(private array $benchmarks) {}

    /**
     * A calculator holding every row of the `fitness_benchmarks` table.
     */
    public static function fromDatabase(): self
    {
        $benchmarks = DB::table('fitness_benchmarks')->get();
        $keyed = [];

        foreach ($benchmarks as $benchmark) {
            $keyed[self::benchmarkKey((int) $benchmark->skill_reports_id, (int) $benchmark->age, (string) $benchmark->gender)] = $benchmark;
        }

        return new self($keyed);
    }

    /**
     * The estimated percentile (0–100, one decimal) of one result, or null when it can't have one: a test
     * without benchmarks, a level outside L0–L7, or a flamingo score code.
     *
     * @param  int  $testId  the result's test id (`skill_reports` id, as stored in SeniorTestResults)
     * @param  ?int  $age  the student's age on the test date, in whole years
     * @param  ?string  $gender  "boys" or "girls"
     */
    public function percentile(int $testId, float $score, string $level, ?int $age, ?string $gender): ?float
    {
        if (! isset(self::BENCHMARK_TEST_IDS[$testId])) {
            return null;
        }

        if ($testId === 17 && in_array($score, self::FLAMINGO_SCORE_CODES, true)) {
            return null;
        }

        if ($level === 'L0') {
            return 0.0;
        }

        if (! isset(self::LEVEL_BANDS[$level])) {
            return null;
        }

        [$bandStart, $bandEnd] = self::LEVEL_BANDS[$level];
        $range = $this->levelRange($testId, $level, $age, $gender);

        // Without a benchmark for this age and gender, the result sits in the middle of its level's band.
        if ($range === null) {
            return round(($bandStart + $bandEnd) / 2, 1);
        }

        [$low, $high] = $range;
        [$weakestEnd, $bestEnd] = in_array($testId, self::LOWER_IS_BETTER_TESTS, true)
            ? [max($low, $high), min($low, $high)]
            : [min($low, $high), max($low, $high)];

        $position = $bestEnd == $weakestEnd
            ? 1.0
            : ($score - $weakestEnd) / ($bestEnd - $weakestEnd);
        $position = max(0.0, min(1.0, $position));

        return round($bandStart + $position * ($bandEnd - $bandStart), 1);
    }

    /**
     * The level a percentile falls in, for showing a student's average percentile as a level.
     */
    public static function levelForPercentile(float $percentile): string
    {
        foreach (array_reverse(self::LEVEL_BANDS, true) as $level => [$bandStart]) {
            if ($percentile >= $bandStart) {
                return $level;
            }
        }

        return 'L1';
    }

    /**
     * The low and high score of a level for one test, age and gender, or null when there is no benchmark.
     *
     * @return array{0: float, 1: float}|null
     */
    private function levelRange(int $testId, string $level, ?int $age, ?string $gender): ?array
    {
        $benchmarkGender = match ($gender) {
            'boys' => 'Boys',
            'girls' => 'Girls',
            default => null,
        };

        if ($age === null || $benchmarkGender === null) {
            return null;
        }

        $benchmark = $this->benchmarks[self::benchmarkKey(self::BENCHMARK_TEST_IDS[$testId], $age, $benchmarkGender)] ?? null;
        $levelNumber = substr($level, 1);
        $low = $benchmark?->{"l{$levelNumber}_low"} ?? null;
        $high = $benchmark?->{"l{$levelNumber}_high"} ?? null;

        if (! is_numeric($low) || ! is_numeric($high)) {
            return null;
        }

        return [(float) $low, (float) $high];
    }

    private static function benchmarkKey(int $benchmarkTestId, int $age, string $gender): string
    {
        return $benchmarkTestId.'|'.$age.'|'.$gender;
    }
}
