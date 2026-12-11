<?php

namespace App\Services\Rankings;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Per-school result counts for the school rankings, from this site's own database.
 *
 * The same class runs on GoForFit and on CISCE (both share the database structure), so both sites count
 * results in exactly the same way. Every result in the academic year counts; a result is positive when:
 * - health: BMI test 18 at level N, or CWSN BMI test 33 at Healthy Fitness Zone;
 * - fitness: a non-CWSN result of tests 16, 17 or 19–23 at L5, L6 or L7 (of L1–L7);
 * - cwsn_fitness: a CWSN score in the Healthy Fitness Zone of its age- and gender-specific benchmark.
 */
class SchoolIndicatorTotals
{
    public const INDICATORS = ['health', 'fitness', 'cwsn_fitness'];

    private const HEALTH_LEVELS = [
        18 => ['counted' => ['UW', 'N', 'OW', 'OB'], 'positive' => 'N'],
        33 => ['counted' => ['Very Lean', 'Healthy Fitness Zone', 'Needs Improvement', 'Health Risk'], 'positive' => 'Healthy Fitness Zone'],
    ];

    private const FITNESS_TEST_IDS = [16, 17, 19, 20, 21, 22, 23];

    private const FITNESS_LEVELS = ['L1', 'L2', 'L3', 'L4', 'L5', 'L6', 'L7'];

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
     * The academic year in progress, which starts in April: 2026-2027 from April 2026 to March 2027.
     */
    public static function currentAcademicYear(): string
    {
        $today = now('Asia/Kolkata');
        $startYear = $today->month >= 4 ? $today->year : $today->year - 1;

        return $startYear.'-'.($startYear + 1);
    }

    /**
     * Totals of each active school with at least one counted result, keyed by school id.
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
     * @param  array<int, array<string, array{positive: int, total: int}>>  $counts
     * @param  array<int|string, mixed>  $termEndDates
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
     * @param  array<int, array<string, array{positive: int, total: int}>>  $counts
     */
    private function addCount(array &$counts, int $schoolId, string $indicator, int $total, int $positive): void
    {
        $counts[$schoolId][$indicator]['total'] = ($counts[$schoolId][$indicator]['total'] ?? 0) + $total;
        $counts[$schoolId][$indicator]['positive'] = ($counts[$schoolId][$indicator]['positive'] ?? 0) + $positive;
    }

    private function nullableText(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }
}
