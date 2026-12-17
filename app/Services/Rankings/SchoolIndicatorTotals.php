<?php

namespace App\Services\Rankings;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * STAGE 1 of the school rankings: counts each school's results ("total") and good results ("positive").
 *
 * The same class runs on GoForFit and on CISCE (both share the database structure), so both sites count
 * results in exactly the same way. Every result in the academic year counts (all terms, not one term).
 *
 * Where each indicator is counted from, and what "positive" means:
 * - health:       SeniorTestResults, BMI test 18 (normal) at level N, or BMI test 33 (CWSN) at Healthy Fitness Zone;
 * - fitness:      SeniorTestResults, non-CWSN tests 16, 17, 19–23 at L5, L6 or L7 (only L1–L7 are counted;
 *                 L0, L8 and N.A. are left out of both total and positive);
 * - cwsn_fitness: CwsnTestResultSummary (one row per student per term, one column per test), each raw score
 *                 checked against cwsn_fitness_benchmarks for the student's age and gender; positive = in HFZ.
 *
 * Why two different tables: SeniorTestResults stores a reliable level for health and fitness, so SQL can
 * count it; for CWSN tests the stored level is often empty, and that table can hold replaced or repeated
 * tests, so the current score of each test is taken from CwsnTestResultSummary and classified here.
 *
 * Example result for one school:
 *   132905 | North India | NI-I | health 160/528 | fitness 420/1666 | cwsn_fitness 0/0
 */
class SchoolIndicatorTotals
{
    /**
     * The three indicators that are counted and ranked, in this order everywhere.
     */
    public const INDICATORS = ['health', 'fitness', 'cwsn_fitness'];

    /**
     * Health (BMI) tests: the levels that are counted in the total, and the one level that is positive.
     * Test 18 is BMI of normal students; test 33 is BMI of CWSN students. Any other level (blank, N.A.) is ignored.
     */
    private const HEALTH_LEVELS = [
        18 => ['counted' => ['UW', 'N', 'OW', 'OB'], 'positive' => 'N'],
        33 => ['counted' => ['Very Lean', 'Healthy Fitness Zone', 'Needs Improvement', 'Health Risk'], 'positive' => 'Healthy Fitness Zone'],
    ];

    /**
     * Fitness tests of normal students (skill_reports ids): 16 Plate Tapping, 17 Flamingo Balance, 19 50 m dash,
     * 20 600 m run/walk, 21 Partial curl-up, 22 Sit and Reach, 23 Push-ups.
     */
    private const FITNESS_TEST_IDS = [16, 17, 19, 20, 21, 22, 23];

    /**
     * The fitness levels that are counted in the total. The level is set from fitness_benchmarks when the
     * result is saved (MySQL function get_fitness_level). L0 (below L1), L8 (above L7) and N.A. are not counted.
     */
    private const FITNESS_LEVELS = ['L1', 'L2', 'L3', 'L4', 'L5', 'L6', 'L7'];

    /**
     * The fitness levels that count as positive.
     */
    private const FITNESS_POSITIVE_LEVELS = ['L5', 'L6', 'L7'];

    /**
     * CWSN tests and their score columns in CwsnTestResultSummary.
     */
    private const CWSN_TEST_COLUMNS = [
        29 => '20m_pacer',
        30 => '15m_pacer',
        32 => '1mile_run_walk',
        35 => 'shoulder_stretch',
        36 => 'sit_and_reach',
        37 => 'modified_apley_test',
        43 => 'curlup',
        44 => 'modified_curlup',
        45 => 'dumbbell_press',
        46 => 'pullup',
        47 => 'pushup',
        48 => 'seated_pushup',
        49 => 'trunk_lift',
        55 => 'Isometric_pushup',
        56 => 'reverse_curl',
        57 => 'modified_pullup',
        58 => '40m_push_walk',
    ];

    /**
     * One-mile run/walk is a time; its benchmark is VO2 max, which needs the student's BMI, so it is not counted.
     */
    private const CWSN_TESTS_NOT_BENCHMARKED = [32];

    /**
     * The academic year in progress (Indian time), which starts in April.
     *
     * Example: on 14 December 2026 → "2026-2027"; on 10 March 2027 → "2026-2027"; on 2 April 2027 → "2027-2028".
     */
    public static function currentAcademicYear(): string
    {
        $today = now('Asia/Kolkata');
        $startYear = $today->month >= 4 ? $today->year : $today->year - 1;

        return $startYear.'-'.($startYear + 1);
    }

    /**
     * Totals of each active school with at least one counted result, keyed by school id. This is the main method.
     *
     * Steps:
     * 1. Find every term of the academic year (terms belong to schools, so this is all schools' terms),
     *    leaving out deleted terms. The term end dates are kept to work out CWSN students' ages.
     * 2. Add the health, fitness and CWSN fitness counts of every school (the three add...Counts methods).
     * 3. Keep only active schools (status = 1) that have a school code, and add their name, region and zone.
     *    Every indicator gets positive/total, with 0/0 when the school has no result for it.
     *
     * Pass $schoolId to count a single school, e.g. to check a school by hand in tinker:
     *   app(SchoolIndicatorTotals::class)->forAcademicYear('2026-2027', 2824);
     *
     * @return array<int, array{school_code: string, school_name: string, state: ?string, district: ?string, region: ?string, zone: ?string, health: array{positive: int, total: int}, fitness: array{positive: int, total: int}, cwsn_fitness: array{positive: int, total: int}}>
     */
    public function forAcademicYear(string $academicYear, ?int $schoolId = null): array
    {
        $terms = DB::table('term_masters')
            ->where('academic_year', $academicYear)
            ->where('is_deleted', 0)
            ->when($schoolId !== null, fn ($query) => $query->where('school_id', $schoolId))
            ->pluck('term_end_date', 'id')
            ->all();

        if ($terms === []) {
            return [];
        }

        $termIds = array_map('intval', array_keys($terms));
        $counts = [];

        $this->addHealthCounts($counts, $termIds, $schoolId);
        $this->addFitnessCounts($counts, $termIds, $schoolId);
        $this->addCwsnFitnessCounts($counts, $terms, $schoolId);

        if ($counts === []) {
            return [];
        }

        $schools = DB::table('schools')
            ->where('status', 1)
            ->whereIn('id', array_keys($counts))
            ->get(['id', 'school_code', 'school_name', 'state', 'district', 'region', 'zonename']);
        $totals = [];

        foreach ($schools as $school) {
            if (blank($school->school_code)) {
                continue;
            }

            $schoolCounts = $counts[(int) $school->id];
            $totals[(int) $school->id] = [
                'school_code' => trim((string) $school->school_code),
                'school_name' => (string) $school->school_name,
                'state' => $this->nullableText($school->state),
                'district' => $this->nullableText($school->district),
                'region' => $this->nullableText($school->region),
                'zone' => $this->nullableText($school->zonename),
            ];

            foreach (self::INDICATORS as $indicator) {
                $totals[(int) $school->id][$indicator] = [
                    'positive' => (int) ($schoolCounts[$indicator]['positive'] ?? 0),
                    'total' => (int) ($schoolCounts[$indicator]['total'] ?? 0),
                ];
            }
        }

        return $totals;
    }

    /**
     * Adds every school's health (BMI) counts from SeniorTestResults.
     *
     * Counts the results of tests 18 and 33 with a valid level (HEALTH_LEVELS), grouped by school, test and level,
     * so MySQL returns only a few rows per school. Normal and CWSN BMI are added into the same health figure.
     *
     * Example (school 132905): test 18 → N 160, OB 160, OW 159, UW 49 → total 528, positive 160 (only N).
     *
     * Note: every row counts, so a BMI that was saved twice for a student in a term is counted twice.
     *
     * @param  array<int, array<string, array{positive: int, total: int}>>  $counts
     * @param  array<int, int>  $termIds
     */
    private function addHealthCounts(array &$counts, array $termIds, ?int $schoolId): void
    {
        $rows = DB::table('SeniorTestResults')
            ->whereIn('TermId', $termIds)
            ->when($schoolId !== null, fn ($query) => $query->where('SchoolID', $schoolId))
            ->where(function ($query): void {
                foreach (self::HEALTH_LEVELS as $testId => $levels) {
                    $query->orWhere(fn ($testQuery) => $testQuery->where('TestTypeID', $testId)->whereIn('level', $levels['counted']));
                }
            })
            ->selectRaw('SchoolID as school_id, TestTypeID as test_id, level, COUNT(*) as result_count')
            ->groupBy('SchoolID', 'TestTypeID', 'level')
            ->get();

        foreach ($rows as $row) {
            $isPositive = $row->level === self::HEALTH_LEVELS[(int) $row->test_id]['positive'];
            $this->addCount($counts, (int) $row->school_id, 'health', (int) $row->result_count, $isPositive ? (int) $row->result_count : 0);
        }
    }

    /**
     * Adds every school's fitness counts from SeniorTestResults.
     *
     * Counts the results of FITNESS_TEST_IDS of normal students (students.is_pwd = '0') at levels L1–L7,
     * grouped by school and level. L5, L6 and L7 are positive.
     *
     * Example: a school with L1 150, L2 200, L3 380, L4 516, L5 220, L6 130, L7 70 (and some L0/L8, not counted)
     *          → total 1666, positive 220 + 130 + 70 = 420.
     *
     * @param  array<int, array<string, array{positive: int, total: int}>>  $counts
     * @param  array<int, int>  $termIds
     */
    private function addFitnessCounts(array &$counts, array $termIds, ?int $schoolId): void
    {
        $rows = DB::table('SeniorTestResults as r')
            ->join('students as s', 's.id', '=', 'r.StudentID')
            ->whereIn('r.TermId', $termIds)
            ->when($schoolId !== null, fn ($query) => $query->where('r.SchoolID', $schoolId))
            ->whereIn('r.TestTypeID', self::FITNESS_TEST_IDS)
            ->where('s.is_pwd', '0')
            ->whereIn('r.level', self::FITNESS_LEVELS)
            ->selectRaw('r.SchoolID as school_id, r.level, COUNT(*) as result_count')
            ->groupBy('r.SchoolID', 'r.level')
            ->get();

        foreach ($rows as $row) {
            $isPositive = in_array($row->level, self::FITNESS_POSITIVE_LEVELS, true);
            $this->addCount($counts, (int) $row->school_id, 'fitness', (int) $row->result_count, $isPositive ? (int) $row->result_count : 0);
        }
    }

    /**
     * Adds every school's CWSN fitness counts from CwsnTestResultSummary.
     *
     * The level can't be counted in SQL here, so each summary row (one student in one term) is read in PHP,
     * 1,000 rows at a time, and every test score in it is classified:
     * 1. Gender must be male/boy(s) or female/girl(s), and the date of birth must be set; otherwise the student is skipped.
     * 2. Age is worked out on the term's end date (not today).
     * 3. For each test with a score, the benchmark of that test, age and gender is looked up; no benchmark → skipped.
     * 4. Each classified score adds 1 to the total, and 1 to positive when it is in the Healthy Fitness Zone:
     *    score >= hfz and not score <= ni.
     *
     * Example: Riya, girl, age 13 on the term end date
     *   15m_pacer 28, benchmark hfz 23 / ni 12 → 28 >= 23 → HFZ       → total +1, positive +1
     *   curlup 20,    benchmark hfz 18 / ni 9  → 20 >= 18 → HFZ       → total +1, positive +1
     *   shoulder_stretch "P | F" → weaker side F = 0, hfz 1 → not HFZ → total +1
     *   Riya adds total 3, positive 2 to her school.
     *
     * The UI lets a student have only one test per category (a different test needs "Retake", which clears the
     * category), so the summary row holds at most one current score per category.
     *
     * @param  array<int, array<string, array{positive: int, total: int}>>  $counts
     * @param  array<int|string, mixed>  $termEndDates  term end date keyed by term id
     */
    private function addCwsnFitnessCounts(array &$counts, array $termEndDates, ?int $schoolId): void
    {
        $benchmarks = $this->cwsnBenchmarks();

        if ($benchmarks === []) {
            return;
        }

        $query = DB::table('CwsnTestResultSummary as summary')
            ->join('students as student', 'student.id', '=', 'summary.student_id')
            ->whereIn('summary.term_id', array_map('intval', array_keys($termEndDates)))
            ->when($schoolId !== null, fn ($query) => $query->where('summary.school_id', $schoolId))
            ->select('summary.id', 'summary.school_id', 'summary.term_id', 'student.dob', 'student.gender');

        foreach (array_keys($benchmarks) as $testId) {
            $query->addSelect('summary.'.self::CWSN_TEST_COLUMNS[$testId].' as score_'.$testId);
        }

        foreach ($query->lazyById(1000, 'summary.id', 'id') as $row) {
            $gender = match (strtolower(trim((string) $row->gender))) {
                'male', 'boy', 'boys' => 'boys',
                'female', 'girl', 'girls' => 'girls',
                default => null,
            };

            if ($gender === null || ! $row->dob) {
                continue;
            }

            $termEndDate = $termEndDates[$row->term_id] ?? null;
            $age = (int) Carbon::parse($row->dob)->diffInYears($termEndDate ? Carbon::parse($termEndDate) : now());

            foreach ($benchmarks as $testId => $testBenchmarks) {
                $score = $this->cwsnScoreValue($row->{'score_'.$testId});
                $benchmark = $testBenchmarks[$age.'|'.$gender] ?? null;

                if ($score === null || $benchmark === null) {
                    continue;
                }

                $isHealthyFitnessZone = $benchmark->hfz !== null && $score >= $benchmark->hfz
                    && ! ($benchmark->ni !== null && $score <= $benchmark->ni);
                $this->addCount($counts, (int) $row->school_id, 'cwsn_fitness', 1, $isHealthyFitnessZone ? 1 : 0);
            }
        }
    }

    /**
     * Benchmarks of each counted CWSN test, keyed by test id and then by "age|boys" or "age|girls".
     *
     * cwsn_fitness_benchmarks is keyed by TestTypeMaster id, so each test (skill_reports id) is mapped through
     * skill_reports.TestTypeMasterID. A test without benchmarks is left out, so its scores are never counted.
     *
     * Example: [43 => ['13|boys' => {hfz: 15, ni: 10, ...}, '13|girls' => {...}, ...], 47 => [...], ...]
     *
     * @return array<int, array<string, object>>
     */
    private function cwsnBenchmarks(): array
    {
        $countedTestIds = array_values(array_diff(array_keys(self::CWSN_TEST_COLUMNS), self::CWSN_TESTS_NOT_BENCHMARKED));
        $testTypes = DB::table('skill_reports')
            ->whereIn('id', $countedTestIds)
            ->pluck('TestTypeMasterID', 'id');
        $benchmarksByType = DB::table('cwsn_fitness_benchmarks')
            ->whereIn('test_type_id', $testTypes->unique()->values())
            ->get()
            ->groupBy('test_type_id');
        $benchmarks = [];

        foreach ($testTypes as $testId => $testTypeId) {
            $typeBenchmarks = $benchmarksByType->get($testTypeId);

            if (! $typeBenchmarks instanceof Collection || $typeBenchmarks->isEmpty()) {
                continue;
            }

            $benchmarks[(int) $testId] = $typeBenchmarks
                ->keyBy(fn (object $benchmark): string => $benchmark->age.'|'.strtolower((string) $benchmark->gender))
                ->all();
        }

        ksort($benchmarks);

        return $benchmarks;
    }

    /**
     * A score as a number: a plain number as it is, and a two-sided "left | right" score as its weaker side (P = 1, F = 0).
     *
     * Examples: "18" → 18.0;  "P | P" → 1.0;  "P | F" → 0.0;  "12 | 9" → 9.0;  "" or "abc" → null (not counted).
     */
    private function cwsnScoreValue(mixed $score): ?float
    {
        if (is_numeric($score)) {
            return (float) $score;
        }

        if (! is_string($score) || ! str_contains($score, '|')) {
            return null;
        }

        $sides = array_map('trim', explode('|', $score));

        if (count($sides) !== 2) {
            return null;
        }

        $sideValues = [];

        foreach ($sides as $side) {
            $sideValue = match (strtoupper($side)) {
                'P' => 1.0,
                'F' => 0.0,
                default => is_numeric($side) ? (float) $side : null,
            };

            if ($sideValue === null) {
                return null;
            }

            $sideValues[] = $sideValue;
        }

        return min($sideValues);
    }

    /**
     * Adds results to a school's running total and positive count of one indicator.
     *
     * Example: addCount($counts, 2824, 'health', 160, 160) then addCount($counts, 2824, 'health', 160, 0)
     *          → $counts[2824]['health'] = ['total' => 320, 'positive' => 160].
     *
     * @param  array<int, array<string, array{positive: int, total: int}>>  $counts
     */
    private function addCount(array &$counts, int $schoolId, string $indicator, int $total, int $positive): void
    {
        $counts[$schoolId][$indicator]['total'] = ($counts[$schoolId][$indicator]['total'] ?? 0) + $total;
        $counts[$schoolId][$indicator]['positive'] = ($counts[$schoolId][$indicator]['positive'] ?? 0) + $positive;
    }

    /**
     * Trims a text value; an empty one becomes null. Example: "  NI-I " → "NI-I";  "" → null.
     */
    private function nullableText(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }
}
