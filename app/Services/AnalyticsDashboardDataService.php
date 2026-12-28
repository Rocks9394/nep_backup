<?php

namespace App\Services;

use App\Services\Rankings\SchoolIndicatorTotals;
use App\Services\Rankings\StateIndicatorMap;
use App\Traits\ReportHelperTrait;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AnalyticsDashboardDataService
{
    use ReportHelperTrait;

    /**
     * CWSN tests whose score must be converted to VO2 max (which needs BMI) before it can be benchmarked,
     * so their results are counted as not benchmarked instead of being compared with the benchmark.
     *
     * @var array<int, int>
     */
    private const CWSN_TESTS_REQUIRING_VO2_MAX = [32];

    /**
     * Health result categories, in the order the class performance breakdown lists them.
     *
     * @var array<int, string>
     */
    private const HEALTH_LEVEL_ORDER = ['UW', 'N', 'OW', 'OB', 'Very Lean', 'Healthy Fitness Zone', 'Needs Improvement', 'Health Risk'];

    /**
     * Fitness result levels, in the order the class performance breakdown lists them.
     *
     * @var array<int, string>
     */
    private const FITNESS_LEVEL_ORDER = ['L1', 'L2', 'L3', 'L4', 'L5', 'L6', 'L7'];

    /**
     * Benchmark outcomes of the CWSN-specific fitness tests, in breakdown order. HFZ is the good level.
     *
     * @var array<int, string>
     */
    private const CWSN_FITNESS_OUTCOME_ORDER = ['NI', 'AFZ', 'HFZ'];

    /**
     * The fewest fitness results a student needs to appear in the student toppers, so one lucky result can't top the list.
     */
    private const STUDENT_TOPPER_MINIMUM_RESULTS = 3;

    /**
     * How many students the school-level toppers list shows per student group.
     */
    private const STUDENT_TOPPER_SCHOOL_SIZE = 5;

    /**
     * How many tied top students a class shows at most.
     */
    private const STUDENT_TOPPER_CLASS_SIZE = 3;

    /**
     * How many top students the class detail view lists for one class.
     */
    private const CLASS_DETAIL_TOPPER_SIZE = 8;

    /**
     * BMI categories of the class detail view and the health result levels that make them up.
     *
     * @var array<string, array<int, string>>
     */
    private const BMI_CATEGORY_LEVELS = [
        'Underweight' => ['UW', 'Very Lean'],
        'Healthy' => ['N', 'Healthy Fitness Zone'],
        'Overweight' => ['OW', 'Needs Improvement'],
        'Obese' => ['OB', 'Health Risk'],
    ];

    /**
     * CWSN-specific fitness test ids and their score columns in CwsnTestResultSummary.
     *
     * @var array<int, string>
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
     * Regular fitness tests for Classes 1–3 and for Classes 4–12.
     *
     * @var array<int, int>
     */
    private const LOWER_CLASS_FITNESS_TESTS = [16, 17];

    /**
     * @var array<int, int>
     */
    private const UPPER_CLASS_FITNESS_TESTS = [19, 20, 21, 22, 23];

    /**
     * TOP PERFORMERS (added 21-12-2026): how many boys and how many girls each top performers list shows.
     */
    private const TOP_PERFORMERS_SIZE = 5;

    /**
     * TOP PERFORMERS (added 21-12-2026): names and score units of the fitness tests that get a percentile,
     * by the test id stored in SeniorTestResults.
     *
     * @var array<int, array{name: string, unit: string}>
     */
    private const PERCENTILE_TESTS = [
        16 => ['name' => 'Plate tapping', 'unit' => 'msec'],
        17 => ['name' => 'Flamingo balance', 'unit' => 'number'],
        19 => ['name' => '50m dash', 'unit' => 'msec'],
        20 => ['name' => '600m run/walk', 'unit' => 'msec'],
        21 => ['name' => 'Partial curl-up', 'unit' => 'number'],
        22 => ['name' => 'Sit and reach', 'unit' => 'mm'],
        23 => ['name' => 'Push-ups', 'unit' => 'number'],
    ];

    public function __construct(
        private NationalHealthDistributionApi $nationalHealthDistributionApi,
        private SchoolIndicatorTotals $schoolIndicatorTotals = new SchoolIndicatorTotals,
        private StateIndicatorMap $stateIndicatorMap = new StateIndicatorMap,
    ) {}

    /**
     * @param  Collection<int, object>  $terms
     * @return array{
     *     students: array{total: int, normal: int, cwsn: int, boys: int, girls: int},
     *     assessment: array{registered: int, completed: int, ongoing: int, yet_to_start: int, completion_percentage: float, ongoing_percentage: float, yet_to_start_percentage: float, uncategorised: int, groups: array{normal: array{registered: int, completed: int, ongoing: int, yet_to_start: int, completed_percentage: float, ongoing_percentage: float, yet_to_start_percentage: float}, cwsn: array{registered: int, completed: int, ongoing: int, yet_to_start: int, completed_percentage: float, ongoing_percentage: float, yet_to_start_percentage: float}}},
     *     health: array{previous_term: ?string, current_term: ?string, categories: array<int, array{label: string, previous: float, current: float, previous_count: int, current_count: int}>, groups: array<string, array<int, array{label: string, previous: float, current: float, previous_count: int, current_count: int}>>, national_percentages: array<int, float>, national_sample_size: int},
     *     fitness: array{target_percentage: float, categories: array<int, array{key: string, name: string, levels: array<string, float>, target_percentage: float, sample_size: int, student_count: int, level_counts: array<string, int>, below_range: int, above_range: int, not_benchmarked: int}>, tests: array<string, array<int, array{name: string, percentage: float, sample_size: int, student_count: int, below_range: int, above_range: int, not_benchmarked: int, terms: array<int, array{label: string, percentage: float, sample_size: int}>}>>},
     *     fitness_levels: array{previous_term: ?string, current_term: ?string, skills: array<int, string>, counts: array{previous: array<string, array<string, int>>, current: array<string, array<string, int>>}},
     *     cwsn: array{assessed_students: int, enrolled_students: int, test_results: int, outcomes: array<string, float>, categories: array<int, array{key: string, name: string, outcomes: array<string, float>, outcome_counts: array<string, int>, sample_size: int, not_benchmarked: int}>, tests: array<string, array<int, array{name: string, percentage: float, outcomes: array<string, float>, outcome_counts: array<string, int>, sample_size: int, not_benchmarked: int, terms: array<int, array{label: string, percentage: float, sample_size: int}>}>>, fitness_test_options: array<int, array{id: int, name: string}>, profile: array{gender: array{boys: int, girls: int, other: int}, disability: array{categories: array<int, array{name: string, count: int, types: array<int, array{name: string, count: int}>}>, unmapped: int}}},
     *     class_performance: array<int, array{name: string, groups: array<string, array{health: ?float, fitness: ?float, health_level: string, fitness_level: string, health_counts: array<string, int>, fitness_counts: array<string, int>, health_students: int, fitness_students: int, healthy_students: int, fit_students: int, fitness_tests: array<int, array{counts: array<string, int>, students: int, complete_students: int, fit_students: int, change: ?float, students_change: ?float}>, enrolled_students: int, tested_students: int, complete_students: int, required_fitness_tests: ?int, healthy_students_change: ?float, fit_students_change: ?float, health_change: ?float, fitness_change: ?float}>}>,
     *     class_performance_summary: array{averages: array<string, array{health: ?float, fitness: ?float}>, fitness_tests: array<int, array{id: int, name: string}>, previous_term: ?string, current_term: ?string},
     *     leaderboard: array{minimum_results: int, groups: array<string, array{eligible: int, school: array<int, array<string, mixed>>, classes: array<int, array<string, mixed>>}>},
     *     top_performers: array{size: int, terms: array<int, array{key: string, label: string}>, groups: array<string, array{label: string, tests: array<int, string>, terms: array<string, array<string, array{ranked: int, students: array<int, array<string, mixed>>}>>}>},
     *     school_comparison: array{health: array{percentage: ?float, positive: int, sample_size: int}, fitness: array{percentage: ?float, positive: int, sample_size: int}, cwsn_fitness: array{percentage: ?float, positive: int, sample_size: int}},
     *     geography: array{available: bool, updated_at: ?string, sources: array<string, int>, school_state: ?string, school_name: ?string, state_names: array<string, string>, minimum_schools: int, minimum_results: int, bands: array<int, int>, indicators: array<string, array<string, mixed>>}
     */
    public function forSchoolYear(int $schoolId, string $academicYear, Collection $terms): array
    {
        $termIds = $terms->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $termLabels = $terms->mapWithKeys(fn (object $term): array => [
            (int) $term->id => (string) $term->term_name,
        ])->all();

        $students = DB::table('students')
            ->where('school_id', $schoolId)
            ->where('academic_year', $academicYear)
            ->whereIn('status', ['active', 'promoted'])
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN is_pwd = '1' THEN 1 ELSE 0 END) as cwsn,
                SUM(CASE WHEN is_pwd = '0' THEN 1 ELSE 0 END) as normal,
                SUM(CASE WHEN LOWER(gender) IN ('male', 'boy', 'boys') THEN 1 ELSE 0 END) as boys,
                SUM(CASE WHEN LOWER(gender) IN ('female', 'girl', 'girls') THEN 1 ELSE 0 END) as girls
            ")
            ->first();

        $assessment = DB::table('schools_assessment')
            ->where('school_id', $schoolId)
            ->where('academic_year', $academicYear)
            ->selectRaw('
                COALESCE(SUM(registered_students), 0) as registered,
                COALESCE(SUM(completed), 0) as completed,
                COALESCE(SUM(ongoing), 0) as ongoing,
                COALESCE(SUM(yet_to_start), 0) as yet_to_start,
                COALESCE(SUM(normal_registered), 0) as normal_registered,
                COALESCE(SUM(normal_completed), 0) as normal_completed,
                COALESCE(SUM(normal_ongoing), 0) as normal_ongoing,
                COALESCE(SUM(normal_yet_to_start), 0) as normal_yet_to_start,
                COALESCE(SUM(cwsn_registered), 0) as cwsn_registered,
                COALESCE(SUM(cwsn_completed), 0) as cwsn_completed,
                COALESCE(SUM(cwsn_ongoing), 0) as cwsn_ongoing,
                COALESCE(SUM(cwsn_yet_to_start), 0) as cwsn_yet_to_start
            ')
            ->first();

        $registered = (int) $assessment->registered;
        $assessmentCompleted = (int) $assessment->completed;

        $healthTermsWithResults = $this->comparisonTermsWithResults(
            $schoolId,
            $academicYear,
            [18, 33],
            ['UW', 'N', 'OW', 'OB', 'Very Lean', 'Healthy Fitness Zone', 'Needs Improvement', 'Health Risk'],
            false
        );
        ['previous' => $previousTerm, 'current' => $currentTerm] = $this->selectComparisonTerms($healthTermsWithResults, $academicYear);
        $healthTermIds = collect([$previousTerm?->id, $currentTerm?->id])
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
        $healthRows = $healthTermIds === []
            ? collect()
            : DB::table('SeniorTestResults as r')
                ->leftJoin('students as s', 's.id', '=', 'r.StudentID')
                ->where('r.SchoolID', $schoolId)
                ->whereIn('r.TermId', $healthTermIds)
                ->whereIn('r.TestTypeID', [18, 33])
                ->whereIn('r.level', ['UW', 'N', 'OW', 'OB', 'Very Lean', 'Healthy Fitness Zone', 'Needs Improvement', 'Health Risk'])
                ->selectRaw('r.TermId as term_id, s.is_pwd as is_pwd, r.level, COUNT(*) as result_count')
                ->groupBy('r.TermId', 's.is_pwd', 'r.level')
                ->get();

        $previousTermId = $previousTerm ? (int) $previousTerm->id : null;
        $currentTermId = $currentTerm ? (int) $currentTerm->id : null;
        $healthCategoriesByGroup = $this->buildHealthCategories($healthRows, $previousTermId, $currentTermId);

        $healthCategories = $healthCategoriesByGroup['all'];

        $fitnessLevelTestIds = [16, 17, 19, 20, 21, 22, 23];
        $fitnessLevelNames = ['L1', 'L2', 'L3', 'L4', 'L5', 'L6', 'L7'];
        ['previous' => $previousFitnessTerm, 'current' => $currentFitnessTerm] = $this->selectComparisonTerms(
            $this->comparisonTermsWithResults($schoolId, $academicYear, $fitnessLevelTestIds, $fitnessLevelNames, true),
            $academicYear
        );
        $fitnessLevelTermIds = collect([$previousFitnessTerm?->id, $currentFitnessTerm?->id])
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
        $fitnessLevelRows = $fitnessLevelTermIds === []
            ? collect()
            : DB::table('SeniorTestResults as r')
                ->join('students as s', 's.id', '=', 'r.StudentID')
                ->join('skill_reports as sr', 'sr.id', '=', 'r.TestTypeID')
                ->where('r.SchoolID', $schoolId)
                ->whereIn('r.TermId', $fitnessLevelTermIds)
                ->whereIn('r.TestTypeID', $fitnessLevelTestIds)
                ->where('s.is_pwd', '0')
                ->whereIn('r.level', $fitnessLevelNames)
                ->selectRaw('r.TermId as term_id, sr.skill_name, r.level, COUNT(*) as result_count')
                ->groupBy('r.TermId', 'sr.skill_name', 'r.level')
                ->get();
        $fitnessLevelCounts = $this->buildFitnessLevelCounts(
            $fitnessLevelRows,
            $previousFitnessTerm ? (int) $previousFitnessTerm->id : null,
            $currentFitnessTerm ? (int) $currentFitnessTerm->id : null
        );

        $fitnessRows = $termIds === []
            ? collect()
            : DB::table('SeniorTestResults as r')
                ->join('students as s', 's.id', '=', 'r.StudentID')
                ->join('skill_reports as sr', 'sr.id', '=', 'r.TestTypeID')
                ->join('TestTypeMaster as test_type', 'test_type.TestTypeID', '=', 'sr.TestTypeMasterID')
                ->join('TestCategoryMaster as category', 'category.TestCategoryID', '=', 'test_type.TestCategoryID')
                ->where('r.SchoolID', $schoolId)
                ->whereIn('r.TermId', $termIds)
                ->whereIn('r.TestTypeID', [16, 17, 19, 20, 21, 22, 23])
                ->where('s.is_pwd', '0')
                ->selectRaw("
                    category.TestCategoryID as category_id,
                    category.TestCategoryName as category_name,
                    sr.id as test_id,
                    sr.skill_name as test_name,
                    r.TermId as term_id,
                    CASE
                        WHEN r.level IN ('L0', 'L1', 'L2', 'L3', 'L4', 'L5', 'L6', 'L7', 'L8') THEN r.level
                        ELSE 'N.A.'
                    END as level,
                    COUNT(*) as result_count
                ")
                ->groupBy('category.TestCategoryID', 'category.TestCategoryName', 'sr.id', 'sr.skill_name', 'r.TermId', 'level')
                ->orderBy('category.TestCategoryID')
                ->orderBy('sr.id')
                ->get();

        $fitnessStudentCounts = $termIds === []
            ? collect()
            : DB::table('SeniorTestResults as r')
                ->join('students as s', 's.id', '=', 'r.StudentID')
                ->join('skill_reports as sr', 'sr.id', '=', 'r.TestTypeID')
                ->join('TestTypeMaster as test_type', 'test_type.TestTypeID', '=', 'sr.TestTypeMasterID')
                ->where('r.SchoolID', $schoolId)
                ->whereIn('r.TermId', $termIds)
                ->whereIn('r.TestTypeID', [16, 17, 19, 20, 21, 22, 23])
                ->where('s.is_pwd', '0')
                ->whereIn('r.level', ['L1', 'L2', 'L3', 'L4', 'L5', 'L6', 'L7'])
                ->selectRaw('test_type.TestCategoryID as category_id, sr.id as test_id, COUNT(DISTINCT r.StudentID) as student_count')
                ->groupBy('test_type.TestCategoryID', 'sr.id')
                ->get();
        $fitnessCategoryStudentCounts = $termIds === []
            ? collect()
            : DB::table('SeniorTestResults as r')
                ->join('students as s', 's.id', '=', 'r.StudentID')
                ->join('skill_reports as sr', 'sr.id', '=', 'r.TestTypeID')
                ->join('TestTypeMaster as test_type', 'test_type.TestTypeID', '=', 'sr.TestTypeMasterID')
                ->where('r.SchoolID', $schoolId)
                ->whereIn('r.TermId', $termIds)
                ->whereIn('r.TestTypeID', [16, 17, 19, 20, 21, 22, 23])
                ->where('s.is_pwd', '0')
                ->whereIn('r.level', ['L1', 'L2', 'L3', 'L4', 'L5', 'L6', 'L7'])
                ->selectRaw('test_type.TestCategoryID as category_id, COUNT(DISTINCT r.StudentID) as student_count')
                ->groupBy('test_type.TestCategoryID')
                ->pluck('student_count', 'category_id');
        $fitnessTestStudentCounts = $fitnessStudentCounts->mapWithKeys(fn (object $row): array => [
            (int) $row->test_id => (int) $row->student_count,
        ]);

        $fitnessLevels = [];
        $fitnessTests = [];
        $categoryNames = [];

        foreach ($fitnessRows as $row) {
            $categoryId = (int) $row->category_id;
            $testId = (int) $row->test_id;
            $termId = (int) $row->term_id;
            $count = (int) $row->result_count;
            $categoryNames[$categoryId] = (string) $row->category_name;
            $fitnessLevels[$categoryId][$row->level] = ($fitnessLevels[$categoryId][$row->level] ?? 0) + $count;
            $fitnessTests[$categoryId][$testId]['name'] = (string) $row->test_name;
            $fitnessTests[$categoryId][$testId]['terms'][$termId][$row->level] = $count;
        }

        // echo "<pre>"; print_r($fitnessRows); exit();

        $fitnessCategories = [];
        $interactiveTests = [];
        $fitnessTargetCount = 0;
        $fitnessResultCount = 0;

        foreach ($categoryNames as $categoryId => $categoryName) {
            $categorySummary = $this->summarizeFitnessLevelCounts($fitnessLevels[$categoryId] ?? []);
            $fitnessTargetCount += $categorySummary['target_count'];
            $fitnessResultCount += $categorySummary['sample_size'];

            $categoryKey = 'category-'.$categoryId;
            $fitnessCategories[] = [
                'key' => $categoryKey,
                'name' => $categoryName,
                'levels' => $categorySummary['levels'],
                'target_percentage' => $categorySummary['target_percentage'],
                'sample_size' => $categorySummary['sample_size'],
                'student_count' => (int) ($fitnessCategoryStudentCounts[$categoryId] ?? 0),
                'level_counts' => $categorySummary['level_counts'],
                'below_range' => $categorySummary['below_range'],
                'above_range' => $categorySummary['above_range'],
                'not_benchmarked' => $categorySummary['not_benchmarked'],
            ];
            $interactiveTests[$categoryKey] = [];

            foreach ($fitnessTests[$categoryId] ?? [] as $testId => $test) {
                $testTerms = [];
                $testLevelCounts = [];

                foreach ($terms as $term) {
                    $termId = (int) $term->id;
                    $termCounts = $test['terms'][$termId] ?? [];
                    $termSummary = $this->summarizeFitnessLevelCounts($termCounts);

                    foreach ($termCounts as $level => $count) {
                        $testLevelCounts[$level] = ($testLevelCounts[$level] ?? 0) + $count;
                    }

                    $testTerms[] = [
                        'label' => $termLabels[$termId] ?? 'Term',
                        'percentage' => $termSummary['target_percentage'],
                        'sample_size' => $termSummary['sample_size'],
                    ];
                }

                $testSummary = $this->summarizeFitnessLevelCounts($testLevelCounts);
                $interactiveTests[$categoryKey][] = [
                    'name' => $test['name'],
                    'percentage' => $testSummary['target_percentage'],
                    'sample_size' => $testSummary['sample_size'],
                    'levels' => $testSummary['levels'],
                    'level_counts' => $testSummary['level_counts'],
                    'student_count' => (int) ($fitnessTestStudentCounts[$testId] ?? 0),
                    'below_range' => $testSummary['below_range'],
                    'above_range' => $testSummary['above_range'],
                    'not_benchmarked' => $testSummary['not_benchmarked'],
                    'terms' => $testTerms,
                ];
            }
        }

        $cwsnColumns = self::CWSN_TEST_COLUMNS;
        $cwsnTests = $termIds === []
            ? collect()
            : DB::table('skill_reports as sr')
                ->join('TestTypeMaster as test_type', 'test_type.TestTypeID', '=', 'sr.TestTypeMasterID')
                ->join('TestCategoryMaster as category', 'category.TestCategoryID', '=', 'test_type.TestCategoryID')
                ->whereIn('sr.id', array_keys($cwsnColumns))
                ->select('sr.id as test_id', 'sr.skill_name as test_name', 'test_type.TestTypeID as test_type_id', 'category.TestCategoryID as category_id', 'category.TestCategoryName as category_name')
                ->orderBy('category.TestCategoryID')
                ->orderBy('sr.id')
                ->get();
        $cwsnFitnessTestOptions = $this->cwsnFitnessTestOptions(array_keys($cwsnColumns));
        $cwsnRows = $termIds === []
            ? collect()
            : DB::table('CwsnTestResultSummary as summary')
                ->join('students as student', 'student.id', '=', 'summary.student_id')
                ->where('summary.school_id', $schoolId)
                ->whereIn('summary.term_id', $termIds)
                ->select('summary.*', 'student.gender', 'student.dob', 'student.id as joined_student_id')
                ->get();
        $cwsnBenchmarks = $cwsnTests->isEmpty()
            ? collect()
            : DB::table('cwsn_fitness_benchmarks')
                ->whereIn('test_type_id', $cwsnTests->pluck('test_type_id')->unique())
                ->get()
                ->groupBy('test_type_id')
                ->map(fn (Collection $benchmarks): Collection => $benchmarks->keyBy(
                    fn (object $benchmark): string => $benchmark->age.'|'.strtolower($benchmark->gender)
                ));
        $termEndDates = $terms->mapWithKeys(fn (object $term): array => [
            (int) $term->id => $term->term_end_date,
        ])->all();
        $cwsnCounts = [];
        $cwsnCategoryNames = [];
        $cwsnStudentIds = [];
        $cwsnResultCount = 0;
        $cwsnOverallCounts = ['NI' => 0, 'AFZ' => 0, 'HFZ' => 0];

        foreach ($cwsnTests as $test) {
            $cwsnCategoryNames[(int) $test->category_id] = (string) $test->category_name;
        }

        foreach ($cwsnRows as $row) {
            $termId = (int) $row->term_id;
            $age = $row->dob
                ? (int) Carbon::parse($row->dob)->diffInYears(Carbon::parse($termEndDates[$termId] ?? now()))
                : null;
            $gender = match (strtolower(trim((string) $row->gender))) {
                'male', 'boy', 'boys' => 'boys',
                'female', 'girl', 'girls' => 'girls',
                default => null,
            };

            foreach ($cwsnTests as $test) {
                $testId = (int) $test->test_id;
                $categoryId = (int) $test->category_id;
                $score = $this->cwsnScoreValue($row->{$cwsnColumns[$testId]});

                if ($score === null || ($testId === 32 && in_array($score, [1000.0, 1001.0, 1002.0], true))) {
                    continue;
                }

                $cwsnResultCount++;
                $cwsnStudentIds[(int) $row->joined_student_id] = true;

                if (in_array($testId, self::CWSN_TESTS_REQUIRING_VO2_MAX, true)) {
                    $cwsnCounts[$categoryId]['not_benchmarked'] = ($cwsnCounts[$categoryId]['not_benchmarked'] ?? 0) + 1;
                    $cwsnCounts[$categoryId]['tests'][$testId]['name'] = (string) $test->test_name;
                    $cwsnCounts[$categoryId]['tests'][$testId]['not_benchmarked'] =
                        ($cwsnCounts[$categoryId]['tests'][$testId]['not_benchmarked'] ?? 0) + 1;

                    continue;
                }

                if ($age === null || $gender === null) {
                    continue;
                }

                $benchmark = $cwsnBenchmarks->get((int) $test->test_type_id)?->get($age.'|'.$gender);

                if (! $benchmark) {
                    continue;
                }

                $outcome = $this->classifyCwsnFitnessOutcome($score, $benchmark);
                $cwsnCounts[$categoryId][$outcome] = ($cwsnCounts[$categoryId][$outcome] ?? 0) + 1;
                $cwsnCounts[$categoryId]['tests'][$testId]['name'] = (string) $test->test_name;
                $cwsnCounts[$categoryId]['tests'][$testId]['terms'][$termId][$outcome] =
                    ($cwsnCounts[$categoryId]['tests'][$testId]['terms'][$termId][$outcome] ?? 0) + 1;
                $cwsnOverallCounts[$outcome]++;
            }
        }

        $cwsnCategories = [];
        $interactiveCwsnTests = [];

        foreach ($cwsnCategoryNames as $categoryId => $categoryName) {
            $counts = $cwsnCounts[$categoryId] ?? [];
            $categoryTotal = ($counts['NI'] ?? 0) + ($counts['AFZ'] ?? 0) + ($counts['HFZ'] ?? 0);
            $categoryNotBenchmarked = (int) ($counts['not_benchmarked'] ?? 0);

            if ($categoryTotal === 0 && $categoryNotBenchmarked === 0) {
                continue;
            }

            $categoryKey = 'cwsn-category-'.$categoryId;
            $cwsnCategories[] = [
                'key' => $categoryKey,
                'name' => $categoryName,
                'outcomes' => [
                    'NI' => $this->percentage($counts['NI'] ?? 0, $categoryTotal),
                    'AFZ' => $this->percentage($counts['AFZ'] ?? 0, $categoryTotal),
                    'HFZ' => $this->percentage($counts['HFZ'] ?? 0, $categoryTotal),
                ],
                'outcome_counts' => [
                    'NI' => (int) ($counts['NI'] ?? 0),
                    'AFZ' => (int) ($counts['AFZ'] ?? 0),
                    'HFZ' => (int) ($counts['HFZ'] ?? 0),
                ],
                'sample_size' => $categoryTotal,
                'not_benchmarked' => $categoryNotBenchmarked,
            ];
            $interactiveCwsnTests[$categoryKey] = [];

            foreach ($counts['tests'] ?? [] as $test) {
                $testTerms = [];
                $testTotal = 0;
                $testOutcomeCounts = ['NI' => 0, 'AFZ' => 0, 'HFZ' => 0];

                foreach ($terms as $term) {
                    $termId = (int) $term->id;
                    $outcomes = $test['terms'][$termId] ?? [];
                    $termTotal = array_sum($outcomes);
                    $testTotal += $termTotal;

                    foreach (array_keys($testOutcomeCounts) as $outcome) {
                        $testOutcomeCounts[$outcome] += (int) ($outcomes[$outcome] ?? 0);
                    }

                    $testTerms[] = [
                        'label' => $termLabels[$termId] ?? 'Term',
                        'percentage' => $this->percentage($outcomes['HFZ'] ?? 0, $termTotal),
                        'sample_size' => $termTotal,
                    ];
                }

                $interactiveCwsnTests[$categoryKey][] = [
                    'name' => $test['name'],
                    'percentage' => $this->percentage($testOutcomeCounts['HFZ'], $testTotal),
                    'outcomes' => array_map(fn (int $count): float => $this->percentage($count, $testTotal), $testOutcomeCounts),
                    'outcome_counts' => $testOutcomeCounts,
                    'sample_size' => $testTotal,
                    'not_benchmarked' => (int) ($test['not_benchmarked'] ?? 0),
                    'terms' => $testTerms,
                ];
            }
        }

        $performanceRows = $termIds === []
            ? collect()
            : DB::table('SeniorTestResults as r')
                ->join('students as s', 's.id', '=', 'r.StudentID')
                ->leftJoin('class as c', 'c.id', '=', 's.class_id')
                ->where('r.SchoolID', $schoolId)
                ->where('s.school_id', $schoolId)
                ->where('s.academic_year', $academicYear)
                ->whereIn('s.status', ['active', 'promoted'])
                ->whereIn('s.is_pwd', ['0', '1'])
                ->whereIn('r.TermId', $termIds)
                ->whereIn('r.TestTypeID', [16, 17, 18, 19, 20, 21, 22, 23, 33])
                ->whereIn('r.level', ['UW', 'N', 'OW', 'OB', 'Very Lean', 'Healthy Fitness Zone', 'Needs Improvement', 'Health Risk', 'L1', 'L2', 'L3', 'L4', 'L5', 'L6', 'L7'])
                ->selectRaw('
                    s.id as student_id,
                    s.student_name,
                    s.gender,
                    s.is_pwd,
                    s.class_id,
                    COALESCE(c.name, CONCAT("Class ", s.class_id)) as class_name,
                    r.TermId as term_id,
                    r.TestTypeID as test_id,
                    r.level,
                    COUNT(*) as result_count
                ')
                ->groupBy('s.id', 's.student_name', 's.gender', 's.is_pwd', 's.class_id', 'c.name', 'r.TermId', 'r.TestTypeID', 'r.level')
                ->orderBy('s.class_id')
                ->get();
        $classLevels = [];
        $classTestLevels = [];
        $classStudentLevels = [];
        $studentTakenTests = [];
        $studentHealthLevelsByTerm = [];
        $studentFitnessTestLevels = [];
        $studentGenders = [];

        $classRows = $this->classChartRows($performanceRows, $this->cwsnClassResultRows($schoolId, $termIds));

        foreach ($classRows as $row) {
            $group = (string) $row->is_pwd === '1' ? 'cwsn' : 'normal';
            $indicator = in_array((int) $row->test_id, [18, 33], true) ? 'health' : 'fitness';
            $count = (int) $row->result_count;
            $className = (string) $row->class_name;
            $studentId = (int) $row->student_id;
            $classStudentLevels[$studentId] ??= [
                'id' => $studentId,
                'name' => (string) $row->student_name,
                'class_name' => $className,
                'group' => $group,
                'levels' => [],
            ];
            $studentTakenTests[$studentId][(int) $row->test_id] = true;
            $studentGenders[$studentId] ??= $this->genderKey($row->gender ?? null);

            if ($row->level === null) {
                continue;
            }

            $classLevels[$className][$group][$indicator][$row->level] =
                ($classLevels[$className][$group][$indicator][$row->level] ?? 0) + $count;
            $classStudentLevels[$studentId]['levels'][$indicator][$row->level] =
                ($classStudentLevels[$studentId]['levels'][$indicator][$row->level] ?? 0) + $count;

            if ($indicator === 'health') {
                $studentHealthLevelsByTerm[$studentId][(int) $row->term_id][$row->level] =
                    ($studentHealthLevelsByTerm[$studentId][(int) $row->term_id][$row->level] ?? 0) + $count;
            } else {
                $testId = (int) $row->test_id;
                $classTestLevels[$className][$group][$testId][$row->level] =
                    ($classTestLevels[$className][$group][$testId][$row->level] ?? 0) + $count;
                $studentFitnessTestLevels[$studentId][$testId][$row->level] =
                    ($studentFitnessTestLevels[$studentId][$testId][$row->level] ?? 0) + $count;
            }
        }

        $classEnrolment = [];

        if ($termIds !== []) {
            $enrolmentRows = DB::table('students as s')
                ->leftJoin('class as c', 'c.id', '=', 's.class_id')
                ->where('s.school_id', $schoolId)
                ->where('s.academic_year', $academicYear)
                ->whereIn('s.status', ['active', 'promoted'])
                ->whereIn('s.is_pwd', ['0', '1'])
                ->selectRaw('COALESCE(c.name, CONCAT("Class ", s.class_id)) as class_name, s.is_pwd, COUNT(*) as student_count')
                ->groupBy('s.class_id', 'c.name', 's.is_pwd')
                ->get();

            foreach ($enrolmentRows as $enrolmentRow) {
                $classEnrolment[(string) $enrolmentRow->class_name][(string) $enrolmentRow->is_pwd === '1' ? 'cwsn' : 'normal'] = (int) $enrolmentRow->student_count;
            }
        }

        $classStudentCounts = $this->countClassStudents(
            $classStudentLevels,
            $studentHealthLevelsByTerm,
            $studentFitnessTestLevels,
            array_flip($termIds),
            $studentTakenTests
        );

        ['previous' => $previousClassTerm, 'current' => $currentClassTerm] = $this->selectComparisonTerms(
            $this->comparisonTermsWithResults(
                $schoolId,
                $academicYear,
                [16, 17, 18, 19, 20, 21, 22, 23, 33],
                [...self::HEALTH_LEVEL_ORDER, ...self::FITNESS_LEVEL_ORDER],
                false
            ),
            $academicYear
        );
        $hasClassTermComparison = $previousClassTerm !== null && $currentClassTerm !== null;
        $classTermRows = ! $hasClassTermComparison
            ? collect()
            : DB::table('SeniorTestResults as r')
                ->join('term_masters as t', 't.id', '=', 'r.TermId')
                ->join('students as s', 's.id', '=', 'r.StudentID')
                ->leftJoin('class as c', 'c.id', '=', 's.class_id')
                ->where('r.SchoolID', $schoolId)
                ->where('s.school_id', $schoolId)
                ->whereColumn('s.academic_year', 't.academic_year')
                ->whereIn('s.status', ['active', 'promoted'])
                ->whereIn('s.is_pwd', ['0', '1'])
                ->whereIn('r.TermId', [(int) $previousClassTerm->id, (int) $currentClassTerm->id])
                ->whereIn('r.TestTypeID', [16, 17, 18, 19, 20, 21, 22, 23, 33])
                ->whereIn('r.level', [...self::HEALTH_LEVEL_ORDER, ...self::FITNESS_LEVEL_ORDER])
                ->selectRaw('
                    s.id as student_id,
                    COALESCE(c.name, CONCAT("Class ", s.class_id)) as class_name,
                    s.is_pwd,
                    r.TermId as term_id,
                    r.TestTypeID as test_id,
                    r.level,
                    COUNT(*) as result_count
                ')
                ->groupBy('s.id', 's.class_id', 'c.name', 's.is_pwd', 'r.TermId', 'r.TestTypeID', 'r.level')
                ->get();
        if ($hasClassTermComparison) {
            $classTermRows = $this->classChartRows(
                $classTermRows,
                $this->cwsnClassResultRows($schoolId, [(int) $previousClassTerm->id, (int) $currentClassTerm->id])
            );
        }

        $classTermChanges = $hasClassTermComparison
            ? array_replace_recursive(
                $this->buildClassTermChanges($classTermRows, (int) $previousClassTerm->id, (int) $currentClassTerm->id),
                $this->buildClassStudentTermChanges($classTermRows, (int) $previousClassTerm->id, (int) $currentClassTerm->id)
            )
            : [];
        $classPerformance = $this->buildClassPerformance($classLevels, $classTermChanges, $classStudentCounts, $classTestLevels, $classEnrolment);
        $classFitnessTestIds = [];

        foreach ($classTestLevels as $groups) {
            foreach ($groups as $tests) {
                $classFitnessTestIds += array_fill_keys(array_keys($tests), true);
            }
        }

        $classPerformanceSummary = [
            'averages' => $this->classPerformanceAverages($classLevels),
            'fitness_tests' => $classFitnessTestIds === []
                ? []
                : DB::table('skill_reports')
                    ->whereIn('id', array_keys($classFitnessTestIds))
                    ->orderBy('id')
                    ->get(['id', 'skill_name'])
                    ->map(fn (object $test): array => ['id' => (int) $test->id, 'name' => (string) $test->skill_name])
                    ->all(),
            'previous_term' => $hasClassTermComparison ? $this->comparisonTermLabel($previousClassTerm) : null,
            'current_term' => $hasClassTermComparison ? $this->comparisonTermLabel($currentClassTerm) : null,
        ];

        $leaderboard = $this->buildStudentToppers(
            $classStudentLevels,
            $studentHealthLevelsByTerm,
            array_flip($termIds),
            array_column($classPerformance, 'name')
        );
        // TOP PERFORMERS (21-12-2026): fitness percentiles, read once for Top performers and the Class detail toppers
        $percentileResults = $this->percentileResults($schoolId, $academicYear, $terms);
        $classDetails = $this->buildClassDetails(
            $classStudentLevels,
            $studentHealthLevelsByTerm,
            $studentGenders,
            array_flip($termIds),
            $percentileResults
        );

        // NATIONAL HEALTH REFRESH (23-12-2026): read the saved copy (refreshed hourly by analytics:refresh-national-data)
        // instead of fetchDistribution(), which made the page wait on the CISCE site, up to 10-60 seconds when it was slow or down.
        $nationalHealthDistribution = $this->nationalHealthDistributionApi->cachedDistribution();
        $schoolTotals = $this->schoolIndicatorTotals->forAcademicYear($academicYear, $schoolId)[$schoolId] ?? null;
        $schoolComparison = [];

        foreach (SchoolIndicatorTotals::INDICATORS as $indicator) {
            $schoolComparison[$indicator] = $this->comparisonRate(
                (int) ($schoolTotals[$indicator]['positive'] ?? 0),
                (int) ($schoolTotals[$indicator]['total'] ?? 0)
            );
        }

        $schoolLocation = DB::table('schools')->where('id', $schoolId)->first(['state', 'school_code']);
        $stateMap = $this->stateIndicatorMap->forAcademicYear(
            $academicYear,
            $schoolLocation?->state,
            $schoolLocation?->school_code
        );

        return [
            'students' => [
                'total' => (int) $students->total,
                'normal' => (int) $students->normal,
                'cwsn' => (int) $students->cwsn,
                'boys' => (int) $students->boys,
                'girls' => (int) $students->girls,
            ],
            'assessment' => [
                'registered' => $registered,
                'completed' => $assessmentCompleted,
                'ongoing' => (int) $assessment->ongoing,
                'yet_to_start' => (int) $assessment->yet_to_start,
                'completion_percentage' => $this->percentage($assessmentCompleted, $registered),
                'ongoing_percentage' => $this->percentage((int) $assessment->ongoing, $registered),
                'yet_to_start_percentage' => $this->percentage((int) $assessment->yet_to_start, $registered),
                'uncategorised' => max(0, $registered - $assessmentCompleted - (int) $assessment->ongoing - (int) $assessment->yet_to_start),
                'groups' => [
                    'normal' => $this->assessmentGroupSummary($assessment, 'normal'),
                    'cwsn' => $this->assessmentGroupSummary($assessment, 'cwsn'),
                ],
            ],
            'health' => [
                'previous_term' => $previousTerm ? $this->comparisonTermLabel($previousTerm) : null,
                'current_term' => $currentTerm ? $this->comparisonTermLabel($currentTerm) : null,
                'categories' => $healthCategories,
                'groups' => $healthCategoriesByGroup,
                'national_percentages' => $nationalHealthDistribution['percentages'],
                'national_sample_size' => $nationalHealthDistribution['sample_size'],
            ],
            'fitness' => [
                'target_percentage' => $this->percentage($fitnessTargetCount, $fitnessResultCount),
                'categories' => $fitnessCategories,
                'tests' => $interactiveTests,
            ],
            'fitness_levels' => [
                'previous_term' => $previousFitnessTerm ? $this->comparisonTermLabel($previousFitnessTerm) : null,
                'current_term' => $currentFitnessTerm ? $this->comparisonTermLabel($currentFitnessTerm) : null,
                'skills' => $fitnessLevelCounts['skills'],
                'counts' => [
                    'previous' => $fitnessLevelCounts['previous'],
                    'current' => $fitnessLevelCounts['current'],
                ],
            ],
            'cwsn' => [
                'assessed_students' => count($cwsnStudentIds),
                'enrolled_students' => (int) $students->cwsn,
                'test_results' => $cwsnResultCount,
                'outcomes' => [
                    'NI' => $this->percentage($cwsnOverallCounts['NI'], array_sum($cwsnOverallCounts)),
                    'AFZ' => $this->percentage($cwsnOverallCounts['AFZ'], array_sum($cwsnOverallCounts)),
                    'HFZ' => $this->percentage($cwsnOverallCounts['HFZ'], array_sum($cwsnOverallCounts)),
                ],
                'categories' => $cwsnCategories,
                'tests' => $interactiveCwsnTests,
                'fitness_test_options' => $cwsnFitnessTestOptions,
                'profile' => $this->cwsnStudentProfile($schoolId, $academicYear),
            ],
            'class_performance' => $classPerformance,
            'class_performance_summary' => $classPerformanceSummary,
            'leaderboard' => $leaderboard,
            // TOP PERFORMERS (added 21-12-2026): students ranked by average fitness percentile
            'top_performers' => $this->topPerformers($percentileResults),
            // CONSISTENT PERFORMERS (21-12-2026): students strong in each of the last 2 (or 3) terms
            // CROSS-YEAR (21-12-2026): the terms can reach back into the 2 previous academic years
            'consistent_performers' => $this->consistentPerformers($this->consistencyResults($schoolId, $academicYear, $terms, $percentileResults)),
            'class_details' => $classDetails,
            'school_comparison' => $schoolComparison,
            'geography' => $stateMap,
        ];
    }

    /**
     * Terms of the school, in the selected and the previous academic year, that have results for the given tests.
     *
     * @param  array<int, int>  $testTypeIds
     * @param  array<int, string>  $levels
     * @return Collection<int, object>
     */
    private function comparisonTermsWithResults(int $schoolId, string $academicYear, array $testTypeIds, array $levels, bool $normalStudentsOnly): Collection
    {
        return DB::table('term_masters as t')
            ->join('SeniorTestResults as r', function ($join): void {
                $join->on('r.TermId', '=', 't.id')->on('r.SchoolID', '=', 't.school_id');
            })
            ->when($normalStudentsOnly, fn ($query) => $query
                ->join('students as s', 's.id', '=', 'r.StudentID')
                ->where('s.is_pwd', '0'))
            ->where('t.school_id', $schoolId)
            ->whereIn('t.academic_year', [$academicYear, $this->previousAcademicYear($academicYear)])
            ->whereIn('r.TestTypeID', $testTypeIds)
            ->whereIn('r.level', $levels)
            ->select('t.id', 't.term_name', 't.academic_year', 't.term_start_date')
            ->distinct()
            ->get();
    }

    /**
     * Pick the terms a term-comparison chart compares.
     *
     * The current term is the latest term of the selected academic year that has results. The previous term is
     * the closest earlier term with results, from the same or the previous academic year. Terms without results
     * are never picked, so a new or duplicate empty term cannot replace real data with empty bars.
     *
     * @param  Collection<int, object>  $termsWithResults
     * @return array{previous: ?object, current: ?object}
     */
    private function selectComparisonTerms(Collection $termsWithResults, string $academicYear): array
    {
        $orderedTerms = $termsWithResults
            ->sortBy([['term_start_date', 'asc'], ['id', 'asc']])
            ->values();
        $currentTerm = $orderedTerms
            ->filter(fn (object $term): bool => $term->academic_year === $academicYear)
            ->last();

        if (! $currentTerm) {
            return ['previous' => null, 'current' => null];
        }

        $allowedYears = [$academicYear, $this->previousAcademicYear($academicYear)];
        $currentPosition = $orderedTerms->search(fn (object $term): bool => (int) $term->id === (int) $currentTerm->id);
        $previousTerm = $orderedTerms
            ->take($currentPosition)
            ->filter(fn (object $term): bool => in_array($term->academic_year, $allowedYears, true))
            ->last();

        return ['previous' => $previousTerm, 'current' => $currentTerm];
    }

    private function previousAcademicYear(string $academicYear): string
    {
        if (! preg_match('/^(\d{4})-(\d{4})$/', $academicYear, $years)) {
            return $academicYear;
        }

        return ((int) $years[1] - 1).'-'.((int) $years[2] - 1);
    }

    /**
     * Label a term with its academic year, for example "Term-2 (2025-26)".
     */
    private function comparisonTermLabel(object $term): string
    {
        $academicYear = (string) $term->academic_year;
        $shortYear = preg_match('/^(\d{4})-\d{2}(\d{2})$/', $academicYear, $years)
            ? $years[1].'-'.$years[2]
            : $academicYear;

        return trim((string) $term->term_name).' ('.$shortYear.')';
    }

    /**
     * Count L1–L7 results per skill for the previous and current term.
     *
     * @param  Collection<int, object>  $rows
     * @return array{skills: array<int, string>, previous: array<string, array<string, int>>, current: array<string, array<string, int>>}
     */
    private function buildFitnessLevelCounts(Collection $rows, ?int $previousTermId, ?int $currentTermId): array
    {
        $emptyLevels = array_fill_keys(['L1', 'L2', 'L3', 'L4', 'L5', 'L6', 'L7'], 0);
        $counts = ['previous' => [], 'current' => []];

        foreach ($rows as $row) {
            $termId = (int) $row->term_id;
            $period = match (true) {
                $currentTermId !== null && $termId === $currentTermId => 'current',
                $previousTermId !== null && $termId === $previousTermId => 'previous',
                default => null,
            };
            $level = (string) $row->level;

            if ($period === null || ! array_key_exists($level, $emptyLevels)) {
                continue;
            }

            $skill = (string) $row->skill_name;
            $counts[$period][$skill] ??= $emptyLevels;
            $counts[$period][$skill][$level] += (int) $row->result_count;
        }

        $skills = array_values(array_unique([...array_keys($counts['previous']), ...array_keys($counts['current'])]));
        sort($skills, SORT_NATURAL | SORT_FLAG_CASE);

        foreach ($skills as $skill) {
            if ($previousTermId !== null) {
                $counts['previous'][$skill] ??= $emptyLevels;
            }

            $counts['current'][$skill] ??= $emptyLevels;
        }

        return [
            'skills' => $skills,
            'previous' => $counts['previous'],
            'current' => $counts['current'],
        ];
    }

    /**
     * @return array{
     *     all: array<int, array{label: string, previous: float, current: float, previous_count: int, current_count: int}>,
     *     normal: array<int, array{label: string, previous: float, current: float, previous_count: int, current_count: int}>,
     *     cwsn: array<int, array{label: string, previous: float, current: float, previous_count: int, current_count: int}>
     * }
     */
    private function buildHealthCategories(Collection $healthRows, ?int $previousTermId, ?int $currentTermId): array
    {
        $categoryLevels = [
            'Underweight' => ['UW', 'Very Lean'],
            'Healthy' => ['N', 'Healthy Fitness Zone'],
            'Overweight' => ['OW', 'Needs Improvement'],
            'Obese' => ['OB', 'Health Risk'],
        ];
        $healthLevelsByGroup = ['all' => [], 'normal' => [], 'cwsn' => []];
        $healthTotalsByGroup = ['all' => [], 'normal' => [], 'cwsn' => []];

        foreach ($healthRows as $row) {
            $studentGroup = (string) $row->is_pwd === '1' ? 'cwsn' : ((string) $row->is_pwd === '0' ? 'normal' : null);
            $resultCount = (int) $row->result_count;
            $groups = $studentGroup === null ? ['all'] : ['all', $studentGroup];

            foreach ($groups as $group) {
                $healthTotalsByGroup[$group][$row->term_id] = ($healthTotalsByGroup[$group][$row->term_id] ?? 0) + $resultCount;
                $healthLevelsByGroup[$group][$row->term_id][$row->level] = ($healthLevelsByGroup[$group][$row->term_id][$row->level] ?? 0) + $resultCount;
            }
        }

        $healthCategoriesByGroup = [];

        foreach ($healthLevelsByGroup as $group => $groupLevels) {
            foreach ($categoryLevels as $label => $levels) {
                $previousCount = array_sum(array_map(
                    fn (string $level): int => $groupLevels[$previousTermId][$level] ?? 0,
                    $levels
                ));
                $currentCount = array_sum(array_map(
                    fn (string $level): int => $groupLevels[$currentTermId][$level] ?? 0,
                    $levels
                ));

                $healthCategoriesByGroup[$group][] = [
                    'label' => $label,
                    'previous' => $this->percentage($previousCount, $healthTotalsByGroup[$group][$previousTermId] ?? 0),
                    'current' => $this->percentage($currentCount, $healthTotalsByGroup[$group][$currentTermId] ?? 0),
                    'previous_count' => $previousCount,
                    'current_count' => $currentCount,
                ];
            }
        }

        return $healthCategoriesByGroup;
    }

    /**
     * @param  array<string, array<string, int>>  $levels
     * @return array{health: ?float, fitness: ?float, health_level: string, fitness_level: string}
     */
    private function summarizeLevels(array $levels): array
    {
        $healthLevels = $levels['health'] ?? [];
        $fitnessLevels = $levels['fitness'] ?? [];
        $healthTotal = array_sum($healthLevels);
        $fitnessTotal = array_sum($fitnessLevels);
        $healthLevelCounts = $healthLevels;
        $fitnessLevelCounts = $fitnessLevels;
        arsort($healthLevelCounts);
        arsort($fitnessLevelCounts);

        return [
            'health' => $healthTotal > 0
                ? $this->percentage(
                    ($healthLevels['N'] ?? 0) + ($healthLevels['Healthy Fitness Zone'] ?? 0),
                    $healthTotal
                )
                : null,
            'fitness' => $fitnessTotal > 0
                ? $this->percentage(
                    ($fitnessLevels['L5'] ?? 0) + ($fitnessLevels['L6'] ?? 0) + ($fitnessLevels['L7'] ?? 0) + ($fitnessLevels['HFZ'] ?? 0),
                    $fitnessTotal
                )
                : null,
            'health_level' => $healthLevelCounts === [] ? '—' : (string) array_key_first($healthLevelCounts),
            'fitness_level' => $fitnessLevelCounts === [] ? '—' : (string) array_key_first($fitnessLevelCounts),
        ];
    }

    /**
     * Build the class performance chart rows for normal and CWSN students: rates, most common level,
     * result counts per level, students tested, and the change in each rate between the comparison terms.
     *
     * @param  array<string, array<string, array<string, array<string, int>>>>  $classLevels
     * @param  array<string, array<string, array{health?: ?float, fitness?: ?float, fitness_tests?: array<int, ?float>, healthy?: ?float, fit?: ?float, fit_tests?: array<int, ?float>}>>  $classTermChanges
     * @param  array<string, array<string, array{health: int, fitness: int, tested: int, complete: int, healthy: int, fit: int, tests: array<int, array{students: int, complete: int, fit: int}>}>>  $classStudentCounts
     * @param  array<string, array<string, array<int, array<string, int>>>>  $classTestLevels  Fitness result counts per test id.
     * @param  array<string, array<string, int>>  $classEnrolment  Enrolled students per class and group.
     * @return array<int, array{name: string, groups: array<string, array{health: ?float, fitness: ?float, health_level: string, fitness_level: string, health_counts: array<string, int>, fitness_counts: array<string, int>, health_students: int, fitness_students: int, healthy_students: int, fit_students: int, fitness_tests: array<int, array{counts: array<string, int>, students: int, complete_students: int, fit_students: int, change: ?float, students_change: ?float}>, enrolled_students: int, tested_students: int, complete_students: int, required_fitness_tests: ?int, healthy_students_change: ?float, fit_students_change: ?float, health_change: ?float, fitness_change: ?float}>}>
     */
    private function buildClassPerformance(array $classLevels, array $classTermChanges, array $classStudentCounts = [], array $classTestLevels = [], array $classEnrolment = []): array
    {
        $classPerformance = [];

        foreach ($classLevels as $className => $groups) {
            $groupSummaries = [];

            foreach (['normal', 'cwsn'] as $group) {
                $levels = $groups[$group] ?? [];
                $studentCounts = $classStudentCounts[$className][$group] ?? [];
                $fitnessTests = [];

                foreach ($classTestLevels[$className][$group] ?? [] as $testId => $testLevels) {
                    $fitnessTests[$testId] = [
                        'counts' => $this->orderLevelCounts($testLevels, [...self::FITNESS_LEVEL_ORDER, ...self::CWSN_FITNESS_OUTCOME_ORDER]),
                        'students' => $studentCounts['tests'][$testId]['students'] ?? 0,
                        'complete_students' => $studentCounts['tests'][$testId]['complete'] ?? 0,
                        'fit_students' => $studentCounts['tests'][$testId]['fit'] ?? 0,
                        'change' => $classTermChanges[$className][$group]['fitness_tests'][$testId] ?? null,
                        'students_change' => $classTermChanges[$className][$group]['fit_tests'][$testId] ?? null,
                    ];
                }

                ksort($fitnessTests);
                $groupSummaries[$group] = $this->summarizeLevels($levels) + [
                    'health_counts' => $this->orderLevelCounts($levels['health'] ?? [], self::HEALTH_LEVEL_ORDER),
                    'fitness_counts' => $this->orderLevelCounts($levels['fitness'] ?? [], [...self::FITNESS_LEVEL_ORDER, ...self::CWSN_FITNESS_OUTCOME_ORDER]),
                    'health_students' => $studentCounts['health'] ?? 0,
                    'fitness_students' => $studentCounts['fitness'] ?? 0,
                    'healthy_students' => $studentCounts['healthy'] ?? 0,
                    'fit_students' => $studentCounts['fit'] ?? 0,
                    'fitness_tests' => $fitnessTests,
                    'enrolled_students' => $classEnrolment[$className][$group] ?? 0,
                    'tested_students' => $studentCounts['tested'] ?? 0,
                    'complete_students' => $studentCounts['complete'] ?? 0,
                    'required_fitness_tests' => $this->requiredFitnessTests((string) $className, $group)['count'] ?? null,
                    'healthy_students_change' => $classTermChanges[$className][$group]['healthy'] ?? null,
                    'fit_students_change' => $classTermChanges[$className][$group]['fit'] ?? null,
                    'health_change' => $classTermChanges[$className][$group]['health'] ?? null,
                    'fitness_change' => $classTermChanges[$className][$group]['fitness'] ?? null,
                ];
            }

            $classPerformance[] = [
                'name' => (string) $className,
                'groups' => $groupSummaries,
            ];
        }

        usort($classPerformance, fn (array $first, array $second): int => $this->classSortKey($first['name']) <=> $this->classSortKey($second['name']));

        return $classPerformance;
    }

    /**
     * Where a class comes in school order: pre-primary classes first (Pre Nursery, Nursery, LKG, KG,
     * UKG), then Class 1 to 12 by number, then any other class by name.
     *
     * @return array{0: int, 1: int, 2: string}
     */
    private function classSortKey(string $className): array
    {
        $normalisedName = strtolower((string) preg_replace('/[^a-z0-9]+/i', '', $className));
        $preprimaryOrder = ['prenursery' => 0, 'nursery' => 1, 'lkg' => 2, 'kg' => 3, 'ukg' => 4];

        if (isset($preprimaryOrder[$normalisedName])) {
            return [0, $preprimaryOrder[$normalisedName], ''];
        }

        $grade = $this->classGrade($className);

        return $grade === null ? [2, 0, strtolower($className)] : [1, $grade, ''];
    }

    /**
     * Students per class and group: how many have health and fitness results, how many have any result,
     * how many completed the tests their class requires, and among those how many are healthy and fit
     * (same rules as the top classes panel). Per fitness test: how many took it, how many of those
     * completed their class's tests, and how many of those reached L5–L7 (or HFZ) in at least half of
     * their results for it.
     *
     * @param  array<int, array{class_name: string, group: string, levels: array<string, array<string, int>>}>  $studentLevels
     * @param  array<int, array<int, array<string, int>>>  $studentHealthLevelsByTerm
     * @param  array<int, array<int, array<string, int>>>  $studentFitnessTestLevels  Student id => test id => level counts.
     * @param  array<int, int>  $termOrder  Term id => position, earliest term first.
     * @param  array<int, array<int, bool>>|null  $studentTakenTests  Student id => test ids taken; null treats every student as complete.
     * @return array<string, array<string, array{health: int, fitness: int, tested: int, complete: int, healthy: int, fit: int, tests: array<int, array{students: int, complete: int, fit: int}>}>>
     */
    private function countClassStudents(array $studentLevels, array $studentHealthLevelsByTerm = [], array $studentFitnessTestLevels = [], array $termOrder = [], ?array $studentTakenTests = null): array
    {
        $counts = [];

        foreach ($studentLevels as $studentId => $student) {
            $className = $student['class_name'];
            $group = $student['group'];
            $counts[$className][$group] ??= ['health' => 0, 'fitness' => 0, 'tested' => 0, 'complete' => 0, 'healthy' => 0, 'fit' => 0, 'tests' => []];
            $healthLevels = $student['levels']['health'] ?? [];
            $fitnessLevels = $student['levels']['fitness'] ?? [];
            $isComplete = $studentTakenTests === null
                || $this->meetsTestRequirement($className, $group, $healthLevels !== [], array_keys($studentTakenTests[$studentId] ?? []));
            $counts[$className][$group]['tested']++;

            if ($isComplete) {
                $counts[$className][$group]['complete']++;
            }

            if ($healthLevels !== []) {
                $counts[$className][$group]['health']++;

                if ($isComplete && $this->isHealthyInLatestTerm($studentHealthLevelsByTerm[$studentId] ?? [], $termOrder)) {
                    $counts[$className][$group]['healthy']++;
                }
            }

            if ($fitnessLevels !== []) {
                $counts[$className][$group]['fitness']++;

                if ($isComplete && $this->isFitFromLevels($fitnessLevels)) {
                    $counts[$className][$group]['fit']++;
                }
            }

            foreach ($studentFitnessTestLevels[$studentId] ?? [] as $testId => $testLevels) {
                $counts[$className][$group]['tests'][$testId] ??= ['students' => 0, 'complete' => 0, 'fit' => 0];
                $counts[$className][$group]['tests'][$testId]['students']++;

                if ($isComplete) {
                    $counts[$className][$group]['tests'][$testId]['complete']++;

                    if ($this->isFitFromLevels($testLevels)) {
                        $counts[$className][$group]['tests'][$testId]['fit']++;
                    }
                }
            }
        }

        return $counts;
    }

    /**
     * Class number of a class name such as "Class 7", or null for classes without a number (KG, Nursery).
     */
    private function classGrade(string $className): ?int
    {
        return preg_match('/^Class\s+(\d+)$/i', trim($className), $matches) === 1 ? (int) $matches[1] : null;
    }

    /**
     * Fitness tests a student must take, besides BMI: Classes 1–3 take the 2 lower-class tests, Classes
     * 4–12 the 5 upper-class tests, and CWSN students in Classes 5–12 any 3 CWSN-specific tests.
     * Classes without a number have no requirement.
     *
     * @return array{tests: array<int, int>, count: int}|null
     */
    private function requiredFitnessTests(string $className, string $group): ?array
    {
        $grade = $this->classGrade($className);

        return match (true) {
            $grade === null || $grade < 1 => null,
            $grade <= 3 => ['tests' => self::LOWER_CLASS_FITNESS_TESTS, 'count' => 2],
            $group === 'cwsn' && $grade >= 5 => ['tests' => array_keys(self::CWSN_TEST_COLUMNS), 'count' => 3],
            default => ['tests' => self::UPPER_CLASS_FITNESS_TESTS, 'count' => 5],
        };
    }

    /**
     * Whether a student took BMI and enough of the fitness tests their class requires. Students in
     * classes without a requirement only need a BMI result and one fitness test.
     *
     * @param  array<int, int>  $takenTestIds
     */
    private function meetsTestRequirement(string $className, string $group, bool $hasBmi, array $takenTestIds): bool
    {
        if (! $hasBmi) {
            return false;
        }

        $requirement = $this->requiredFitnessTests($className, $group);

        if ($requirement === null) {
            return array_diff($takenTestIds, [18, 33]) !== [];
        }

        return count(array_intersect($takenTestIds, $requirement['tests'])) >= $requirement['count'];
    }

    /**
     * Swap the regular fitness results of CWSN students in Classes 5–12 for their CWSN-specific test
     * outcomes, which is what their fitness is judged on in the class performance card.
     *
     * @param  Collection<int, object>  $regularRows
     * @param  Collection<int, object>  $cwsnRows
     * @return Collection<int, object>
     */
    private function classChartRows(Collection $regularRows, Collection $cwsnRows): Collection
    {
        return $regularRows
            ->reject(fn (object $row): bool => (string) $row->is_pwd === '1'
                && ! in_array((int) $row->test_id, [18, 33], true)
                && ($this->classGrade((string) $row->class_name) ?? 0) >= 5)
            ->concat($cwsnRows)
            ->values();
    }

    /**
     * CWSN-specific fitness results of CWSN students in Classes 5–12, one row per student, term and test,
     * shaped like the class performance result rows. Each score is classified NI, AFZ or HFZ against the
     * age- and gender-based benchmark, as in the CWSN panel; a score that cannot be benchmarked gets a
     * null level, so it counts as taken but not towards any rate.
     *
     * @param  array<int, int>  $termIds
     * @return Collection<int, object>
     */
    private function cwsnClassResultRows(int $schoolId, array $termIds): Collection
    {
        if ($termIds === []) {
            return collect();
        }

        $testTypeIds = DB::table('skill_reports as sr')
            ->join('TestTypeMaster as test_type', 'test_type.TestTypeID', '=', 'sr.TestTypeMasterID')
            ->whereIn('sr.id', array_keys(self::CWSN_TEST_COLUMNS))
            ->pluck('test_type.TestTypeID', 'sr.id');
        $benchmarks = $testTypeIds->isEmpty()
            ? collect()
            : DB::table('cwsn_fitness_benchmarks')
                ->whereIn('test_type_id', $testTypeIds->unique()->values())
                ->get()
                ->groupBy('test_type_id')
                ->map(fn (Collection $rows): Collection => $rows->keyBy(
                    fn (object $benchmark): string => $benchmark->age.'|'.strtolower($benchmark->gender)
                ));
        $termEndDates = DB::table('term_masters')->whereIn('id', $termIds)->pluck('term_end_date', 'id');
        $summaries = DB::table('CwsnTestResultSummary as summary')
            ->join('term_masters as t', 't.id', '=', 'summary.term_id')
            ->join('students as s', 's.id', '=', 'summary.student_id')
            ->leftJoin('class as c', 'c.id', '=', 's.class_id')
            ->where('summary.school_id', $schoolId)
            ->where('s.school_id', $schoolId)
            ->whereColumn('s.academic_year', 't.academic_year')
            ->whereIn('s.status', ['active', 'promoted'])
            ->where('s.is_pwd', '1')
            ->whereIn('summary.term_id', $termIds)
            ->select('summary.*', 's.gender', 's.dob', 's.student_name', 's.class_id')
            ->selectRaw('COALESCE(c.name, CONCAT("Class ", s.class_id)) as class_name')
            ->get();
        $rows = [];

        foreach ($summaries as $summary) {
            if (($this->classGrade((string) $summary->class_name) ?? 0) < 5) {
                continue;
            }

            $termId = (int) $summary->term_id;
            $age = $summary->dob
                ? (int) Carbon::parse($summary->dob)->diffInYears(Carbon::parse($termEndDates[$termId] ?? now()))
                : null;
            $gender = match (strtolower(trim((string) $summary->gender))) {
                'male', 'boy', 'boys' => 'boys',
                'female', 'girl', 'girls' => 'girls',
                default => null,
            };

            foreach (self::CWSN_TEST_COLUMNS as $testId => $column) {
                $score = $this->cwsnScoreValue($summary->{$column} ?? null);

                if ($score === null || ($testId === 32 && in_array($score, [1000.0, 1001.0, 1002.0], true))) {
                    continue;
                }

                $benchmark = in_array($testId, self::CWSN_TESTS_REQUIRING_VO2_MAX, true) || $age === null || $gender === null
                    ? null
                    : $benchmarks->get((int) ($testTypeIds[$testId] ?? 0))?->get($age.'|'.$gender);

                $rows[] = (object) [
                    'student_id' => (int) $summary->student_id,
                    'student_name' => (string) $summary->student_name,
                    'gender' => $summary->gender,
                    'is_pwd' => '1',
                    'class_id' => $summary->class_id,
                    'class_name' => (string) $summary->class_name,
                    'term_id' => $termId,
                    'test_id' => $testId,
                    'level' => $benchmark ? $this->classifyCwsnFitnessOutcome($score, $benchmark) : null,
                    'result_count' => 1,
                ];
            }
        }

        return collect($rows);
    }

    /**
     * Whether a student's latest term of health results is at least half N or Healthy Fitness Zone.
     *
     * @param  array<int, array<string, int>>  $healthByTerm  Term id => level counts.
     * @param  array<int, int>  $termOrder  Term id => position, earliest term first.
     */
    private function isHealthyInLatestTerm(array $healthByTerm, array $termOrder): bool
    {
        if ($healthByTerm === []) {
            return false;
        }

        uksort($healthByTerm, fn (int $first, int $second): int => ($termOrder[$first] ?? -1) <=> ($termOrder[$second] ?? -1));
        $latestHealthLevels = end($healthByTerm);
        $healthyResults = ($latestHealthLevels['N'] ?? 0) + ($latestHealthLevels['Healthy Fitness Zone'] ?? 0);

        return array_sum($latestHealthLevels) > 0 && $healthyResults * 2 >= array_sum($latestHealthLevels);
    }

    /**
     * The school's top fit students, for the whole school and for each class, per student group.
     *
     * A student is scored by the share of their fitness results at L5–L7 (HFZ for CWSN). Only levels
     * L1–L7 and the CWSN outcomes count, as in the class charts. Students with fewer than
     * STUDENT_TOPPER_MINIMUM_RESULTS results are left out. Ties are broken by the number of results at
     * L5–L7, then by the number at L7; students equal on all three share a rank. Health is shown as a
     * badge: true when the latest term's BMI results are at least half healthy, null with no BMI result.
     *
     * @param  array<int, array{id: int, name: string, class_name: string, group: string, levels: array<string, array<string, int>>}>  $studentLevels
     * @param  array<int, array<int, array<string, int>>>  $studentHealthLevelsByTerm
     * @param  array<int, int>  $termOrder  Term id => position, earliest term first.
     * @param  array<int, string>  $classOrder  Class names in the order the class chart lists them.
     * @return array{minimum_results: int, groups: array<string, array{eligible: int, school: array<int, array<string, mixed>>, classes: array<int, array{class_name: string, eligible: int, leader_count: int, students: array<int, array<string, mixed>>}>}>}
     */
    private function buildStudentToppers(array $studentLevels, array $studentHealthLevelsByTerm, array $termOrder, array $classOrder): array
    {
        $countedLevels = array_flip([...self::FITNESS_LEVEL_ORDER, ...self::CWSN_FITNESS_OUTCOME_ORDER]);
        $candidates = [];

        foreach ($studentLevels as $studentId => $student) {
            $fitnessLevels = array_intersect_key($student['levels']['fitness'] ?? [], $countedLevels);
            $results = array_sum($fitnessLevels);

            if ($results < self::STUDENT_TOPPER_MINIMUM_RESULTS) {
                continue;
            }

            $goodResults = ($fitnessLevels['L5'] ?? 0) + ($fitnessLevels['L6'] ?? 0) + ($fitnessLevels['L7'] ?? 0) + ($fitnessLevels['HFZ'] ?? 0);
            $healthByTerm = $studentHealthLevelsByTerm[$studentId] ?? [];

            $candidates[$student['group']][] = [
                'id' => $student['id'],
                'name' => $student['name'],
                'class_name' => $student['class_name'],
                'fitness' => $this->percentage($goodResults, $results),
                'good_results' => $goodResults,
                'top_results' => $fitnessLevels['L7'] ?? 0,
                'results' => $results,
                'healthy' => $healthByTerm === [] ? null : $this->isHealthyInLatestTerm($healthByTerm, $termOrder),
                'rank' => 0,
            ];
        }

        $groups = [];

        foreach (['normal', 'cwsn'] as $group) {
            if (($candidates[$group] ?? []) === []) {
                continue;
            }

            $schoolRanked = $this->rankStudentToppers($candidates[$group]);
            $byClass = [];

            foreach ($schoolRanked as $student) {
                $byClass[$student['class_name']][] = $student;
            }

            $classNames = array_values(array_unique([
                ...array_values(array_filter($classOrder, fn (string $className): bool => isset($byClass[$className]))),
                ...array_keys($byClass),
            ]));
            $classes = [];

            foreach ($classNames as $className) {
                $classRanked = $this->rankStudentToppers($byClass[$className]);
                $leaders = array_values(array_filter($classRanked, fn (array $student): bool => $student['rank'] === 1));

                $classes[] = [
                    'class_name' => (string) $className,
                    'eligible' => count($classRanked),
                    'leader_count' => count($leaders),
                    'students' => array_slice($leaders, 0, self::STUDENT_TOPPER_CLASS_SIZE),
                ];
            }

            $groups[$group] = [
                'eligible' => count($schoolRanked),
                'school' => array_slice($schoolRanked, 0, self::STUDENT_TOPPER_SCHOOL_SIZE),
                'classes' => $classes,
            ];
        }

        return [
            'minimum_results' => self::STUDENT_TOPPER_MINIMUM_RESULTS,
            'groups' => $groups,
        ];
    }

    /**
     * Sorts students best first by fitness share, results at L5–L7 and results at L7, and gives each a
     * competition rank (1, 1, 3). Names only order students who share a rank.
     *
     * @param  array<int, array<string, mixed>>  $students
     * @return array<int, array<string, mixed>>
     */
    private function rankStudentToppers(array $students): array
    {
        $score = fn (array $student): array => [$student['fitness'], $student['good_results'], $student['top_results']];

        usort($students, fn (array $first, array $second): int => ($score($second) <=> $score($first))
            ?: strcasecmp($first['name'], $second['name']));

        $previousScore = null;

        foreach ($students as $position => &$student) {
            if ($score($student) !== $previousScore) {
                $student['rank'] = $position + 1;
                $previousScore = $score($student);
            } else {
                $student['rank'] = $students[$position - 1]['rank'];
            }
        }

        unset($student);

        return $students;
    }

    /**
     * One class at a time, for the class detail view: per student group, class and gender (all, boys,
     * girls), the students tested, each student's fitness level, the students' BMI categories in their
     * latest term, the share of fit and healthy students and the class's top students.
     *
     * A student's fitness level is the upper median of their fitness results (L1–L7, or NI/AFZ/HFZ for
     * CWSN students judged on the CWSN tests), so a student is at L5–L7 exactly when at least half of
     * their results are, which is how a fit student is counted elsewhere. A student's BMI category is the
     * most common category of their latest term's health results. The school row gives the share of fit
     * students in the whole school per gender, for comparing a class with it. Classes are in school order.
     *
     * CLASS TOPPERS BY PERCENTILE (changed 21-12-2026): regular students' toppers are ranked by average fitness
     * percentile over all their class's tests, the same measure as the Top performers section (the latest result
     * of each test in the year). CWSN toppers keep their share of results in the healthy fitness zone (HFZ), as
     * their tests have no percentile cut-offs.
     *
     * @param  array<int, array{id: int, name: string, class_name: string, group: string, levels: array<string, array<string, int>>}>  $studentLevels
     * @param  array<int, array<int, array<string, int>>>  $studentHealthLevelsByTerm
     * @param  array<int, ?string>  $studentGenders  Student id => 'boys', 'girls' or null.
     * @param  array<int, int>  $termOrder  Term id => position, earliest term first.
     * @param  array{term_ids: array<int, int>, students: array<int, array<string, mixed>>}  $percentileResults  from percentileResults()
     * @return array{minimum_results: int, groups: array<string, array{school: array<string, ?float>, classes: array<int, array{class_name: string, genders: array<string, array<string, mixed>>}>}>}
     */
    private function buildClassDetails(array $studentLevels, array $studentHealthLevelsByTerm, array $studentGenders, array $termOrder, array $percentileResults = ['term_ids' => [], 'students' => []]): array
    {
        $countedLevels = array_flip([...self::FITNESS_LEVEL_ORDER, ...self::CWSN_FITNESS_OUTCOME_ORDER]);
        $students = [];

        foreach ($studentLevels as $studentId => $student) {
            $fitnessLevels = array_intersect_key($student['levels']['fitness'] ?? [], $countedLevels);
            $results = array_sum($fitnessLevels);
            $goodResults = ($fitnessLevels['L5'] ?? 0) + ($fitnessLevels['L6'] ?? 0) + ($fitnessLevels['L7'] ?? 0) + ($fitnessLevels['HFZ'] ?? 0);
            $bmiCategory = $this->latestBmiCategory($studentHealthLevelsByTerm[$studentId] ?? [], $termOrder);
            $fitnessLevel = $this->medianFitnessLevel($fitnessLevels);

            // CLASS TOPPERS BY PERCENTILE (21-12-2026): a regular student is a topper candidate with an average
            // percentile over all their class's tests; "fitness" carries it so the existing ranking and bar use it.
            $average = $student['group'] === 'normal' && isset($percentileResults['students'][$studentId])
                ? $this->averagePercentile($percentileResults['students'][$studentId], 'all', $percentileResults['term_ids'])
                : null;
            $percentileTopper = $average === null ? null : [
                'id' => $student['id'],
                'name' => $student['name'],
                'class_name' => $student['class_name'],
                'fitness' => $average['percentile'],
                'percentile' => $average['percentile'],
                'tests' => $average['tests'],
                'good_results' => 0,
                'top_results' => 0,
                'healthy' => $bmiCategory === null ? null : $bmiCategory === 'Healthy',
                'level' => $average['level'],
                'rank' => 0,
            ];

            $students[$student['group']][$student['class_name']][] = [
                'gender' => $studentGenders[$studentId] ?? null,
                'level' => $fitnessLevel,
                'fit' => $results > 0 && $this->isFitFromLevels($fitnessLevels),
                'bmi' => $bmiCategory,
                'topper' => $student['group'] === 'normal' ? $percentileTopper : ($results < self::STUDENT_TOPPER_MINIMUM_RESULTS ? null : [
                    'id' => $student['id'],
                    'name' => $student['name'],
                    'class_name' => $student['class_name'],
                    'fitness' => $this->percentage($goodResults, $results),
                    'good_results' => $goodResults,
                    'top_results' => $fitnessLevels['L7'] ?? 0,
                    'results' => $results,
                    'healthy' => $bmiCategory === null ? null : $bmiCategory === 'Healthy',
                    'level' => $fitnessLevel,
                    'rank' => 0,
                ]),
            ];
        }

        $genderFilters = [
            'all' => fn (array $student): bool => true,
            'boys' => fn (array $student): bool => $student['gender'] === 'boys',
            'girls' => fn (array $student): bool => $student['gender'] === 'girls',
        ];
        $groups = [];

        foreach (['normal', 'cwsn'] as $group) {
            if (($students[$group] ?? []) === []) {
                continue;
            }

            $classNames = array_map('strval', array_keys($students[$group]));
            usort($classNames, fn (string $first, string $second): int => $this->classSortKey($first) <=> $this->classSortKey($second));
            $school = [];
            $classes = [];

            foreach ($genderFilters as $gender => $filter) {
                $schoolStudents = array_filter(array_merge(...array_values($students[$group])), $filter);
                $schoolAssessed = array_filter($schoolStudents, fn (array $student): bool => $student['level'] !== null);
                $school[$gender] = $schoolAssessed === []
                    ? null
                    : $this->percentage(count(array_filter($schoolAssessed, fn (array $student): bool => $student['fit'])), count($schoolAssessed));
            }

            foreach ($classNames as $className) {
                $genders = [];

                foreach ($genderFilters as $gender => $filter) {
                    $genders[$gender] = $this->classDetailStats(array_values(array_filter($students[$group][$className], $filter)));
                }

                $classes[] = ['class_name' => $className, 'genders' => $genders];
            }

            $groups[$group] = ['school' => $school, 'classes' => $classes];
        }

        return [
            'minimum_results' => self::STUDENT_TOPPER_MINIMUM_RESULTS,
            'groups' => $groups,
        ];
    }

    /**
     * The class detail figures for one set of students of a class.
     *
     * @param  array<int, array{gender: ?string, level: ?string, fit: bool, bmi: ?string, topper: ?array<string, mixed>}>  $students
     * @return array{students: int, scale: string, levels: array<string, int>, fitness_students: int, fit_students: int, fit: ?float, bmi: array<string, int>, bmi_students: int, healthy_students: int, healthy: ?float, toppers: array<int, array<string, mixed>>, eligible: int}
     */
    private function classDetailStats(array $students): array
    {
        $levelsGiven = array_values(array_filter(array_column($students, 'level')));
        $isCwsnScale = array_intersect($levelsGiven, self::CWSN_FITNESS_OUTCOME_ORDER) !== [];
        $scale = $isCwsnScale ? self::CWSN_FITNESS_OUTCOME_ORDER : self::FITNESS_LEVEL_ORDER;
        $levels = array_fill_keys($scale, 0);

        foreach ($levelsGiven as $level) {
            if (isset($levels[$level])) {
                $levels[$level]++;
            }
        }

        $bmi = array_fill_keys(array_keys(self::BMI_CATEGORY_LEVELS), 0);

        foreach (array_filter(array_column($students, 'bmi')) as $category) {
            $bmi[$category]++;
        }

        $fitnessStudents = array_sum($levels);
        $fitStudents = count(array_filter($students, fn (array $student): bool => $student['fit'] && isset($levels[$student['level']])));
        $bmiStudents = array_sum($bmi);
        $toppers = $this->rankStudentToppers(array_values(array_filter(array_column($students, 'topper'))));

        return [
            'students' => count($students),
            'scale' => $isCwsnScale ? 'cwsn' : 'levels',
            'levels' => $levels,
            'fitness_students' => $fitnessStudents,
            'fit_students' => $fitStudents,
            'fit' => $fitnessStudents === 0 ? null : $this->percentage($fitStudents, $fitnessStudents),
            'bmi' => $bmi,
            'bmi_students' => $bmiStudents,
            'healthy_students' => $bmi['Healthy'],
            'healthy' => $bmiStudents === 0 ? null : $this->percentage($bmi['Healthy'], $bmiStudents),
            'toppers' => array_slice($toppers, 0, self::CLASS_DETAIL_TOPPER_SIZE),
            'eligible' => count($toppers),
        ];
    }

    /**
     * The upper median of a student's fitness results, or null without results. Levels are ordered
     * L1–L7 and NI, AFZ, HFZ.
     *
     * @param  array<string, int>  $fitnessLevels
     */
    private function medianFitnessLevel(array $fitnessLevels): ?string
    {
        $order = array_flip([...self::FITNESS_LEVEL_ORDER, ...self::CWSN_FITNESS_OUTCOME_ORDER]);
        $fitnessLevels = array_filter($fitnessLevels, fn (int $count): bool => $count > 0);

        if ($fitnessLevels === []) {
            return null;
        }

        uksort($fitnessLevels, fn (string $first, string $second): int => $order[$first] <=> $order[$second]);
        $position = intdiv(array_sum($fitnessLevels), 2);

        foreach ($fitnessLevels as $level => $count) {
            if ($position < $count) {
                return (string) $level;
            }

            $position -= $count;
        }

        return (string) array_key_last($fitnessLevels);
    }

    /**
     * The most common BMI category of a student's latest term of health results, or null without any.
     * A tie goes to the category listed first.
     *
     * @param  array<int, array<string, int>>  $healthByTerm  Term id => level counts.
     * @param  array<int, int>  $termOrder  Term id => position, earliest term first.
     */
    private function latestBmiCategory(array $healthByTerm, array $termOrder): ?string
    {
        if ($healthByTerm === []) {
            return null;
        }

        uksort($healthByTerm, fn (int $first, int $second): int => ($termOrder[$first] ?? -1) <=> ($termOrder[$second] ?? -1));
        $latestHealthLevels = end($healthByTerm);
        $bestCategory = null;
        $bestCount = 0;

        foreach (self::BMI_CATEGORY_LEVELS as $category => $levels) {
            $count = array_sum(array_intersect_key($latestHealthLevels, array_flip($levels)));

            if ($count > $bestCount) {
                $bestCategory = $category;
                $bestCount = $count;
            }
        }

        return $bestCategory;
    }

    /**
     * 'boys', 'girls' or null for a student's recorded gender.
     */
    private function genderKey(?string $gender): ?string
    {
        return match (strtolower(trim((string) $gender))) {
            'male', 'boy', 'boys' => 'boys',
            'female', 'girl', 'girls' => 'girls',
            default => null,
        };
    }

    /**
     * Whether at least half of the given fitness results are at L5–L7.
     *
     * @param  array<string, int>  $fitnessLevels
     */
    private function isFitFromLevels(array $fitnessLevels): bool
    {
        $fitnessTotal = array_sum($fitnessLevels);
        $fitResults = ($fitnessLevels['L5'] ?? 0) + ($fitnessLevels['L6'] ?? 0) + ($fitnessLevels['L7'] ?? 0) + ($fitnessLevels['HFZ'] ?? 0);

        return $fitnessTotal > 0 && $fitResults * 2 >= $fitnessTotal;
    }

    /**
     * Change in each class's share of healthy students, fit students and students at L5–L7 per fitness
     * test from the previous to the current term, in percentage points, per student group. Only students
     * who completed their class's required tests in a term count for it. Within a term a student is
     * healthy when at least half of their health results are N or Healthy Fitness Zone, and fit when at
     * least half of their fitness results (overall or for the test) are L5–L7 or HFZ.
     *
     * @param  Collection<int, object>  $rows  Result counts per student, term, test and level.
     * @return array<string, array<string, array{healthy: ?float, fit: ?float, fit_tests: array<int, ?float>}>>
     */
    private function buildClassStudentTermChanges(Collection $rows, int $previousTermId, int $currentTermId): array
    {
        $students = [];

        foreach ($rows as $row) {
            $term = match ((int) $row->term_id) {
                $previousTermId => 'previous',
                $currentTermId => 'current',
                default => null,
            };

            if ($term === null) {
                continue;
            }

            $studentId = (int) $row->student_id;
            $students[$term][$studentId] ??= [
                'class_name' => (string) $row->class_name,
                'group' => (string) $row->is_pwd === '1' ? 'cwsn' : 'normal',
                'health' => [],
                'fitness' => [],
                'tests' => [],
                'taken' => [],
            ];
            $count = (int) $row->result_count;
            $students[$term][$studentId]['taken'][(int) $row->test_id] = true;

            if ($row->level === null) {
                continue;
            }

            if (in_array((int) $row->test_id, [18, 33], true)) {
                $students[$term][$studentId]['health'][$row->level] = ($students[$term][$studentId]['health'][$row->level] ?? 0) + $count;
            } else {
                $students[$term][$studentId]['fitness'][$row->level] = ($students[$term][$studentId]['fitness'][$row->level] ?? 0) + $count;
                $students[$term][$studentId]['tests'][(int) $row->test_id][$row->level] =
                    ($students[$term][$studentId]['tests'][(int) $row->test_id][$row->level] ?? 0) + $count;
            }
        }

        $tallies = [];

        foreach ($students as $term => $termStudents) {
            foreach ($termStudents as $student) {
                if (! $this->meetsTestRequirement($student['class_name'], $student['group'], $student['health'] !== [], array_keys($student['taken']))) {
                    continue;
                }

                $tally = &$tallies[$student['class_name']][$student['group']][$term];
                $tally ??= ['healthy' => [0, 0], 'fit' => [0, 0], 'tests' => []];

                if ($student['health'] !== []) {
                    $healthy = ($student['health']['N'] ?? 0) + ($student['health']['Healthy Fitness Zone'] ?? 0);
                    $tally['healthy'][0] += $healthy * 2 >= array_sum($student['health']) ? 1 : 0;
                    $tally['healthy'][1]++;
                }

                if ($student['fitness'] !== []) {
                    $tally['fit'][0] += $this->isFitFromLevels($student['fitness']) ? 1 : 0;
                    $tally['fit'][1]++;
                }

                foreach ($student['tests'] as $testId => $testLevels) {
                    $tally['tests'][$testId] ??= [0, 0];
                    $tally['tests'][$testId][0] += $this->isFitFromLevels($testLevels) ? 1 : 0;
                    $tally['tests'][$testId][1]++;
                }

                unset($tally);
            }
        }

        $change = function (?array $previous, ?array $current): ?float {
            if ($previous === null || $current === null || $previous[1] === 0 || $current[1] === 0) {
                return null;
            }

            return round($this->percentage($current[0], $current[1]) - $this->percentage($previous[0], $previous[1]), 1);
        };
        $changes = [];

        foreach ($tallies as $className => $groups) {
            foreach ($groups as $group => $terms) {
                $previous = $terms['previous'] ?? null;
                $current = $terms['current'] ?? null;
                $fitTests = [];

                foreach (array_keys(($previous['tests'] ?? []) + ($current['tests'] ?? [])) as $testId) {
                    $fitTests[$testId] = $change($previous['tests'][$testId] ?? null, $current['tests'][$testId] ?? null);
                }

                $changes[$className][$group] = [
                    'healthy' => $change($previous['healthy'] ?? null, $current['healthy'] ?? null),
                    'fit' => $change($previous['fit'] ?? null, $current['fit'] ?? null),
                    'fit_tests' => $fitTests,
                ];
            }
        }

        return $changes;
    }

    /**
     * Change in each class's healthy and target-zone rates from the previous to the current term, in
     * percentage points, per student group. A rate missing in either term gives no change.
     *
     * @param  Collection<int, object>  $rows
     * @return array<string, array<string, array{health: ?float, fitness: ?float, fitness_tests?: array<int, ?float>}>>
     */
    private function buildClassTermChanges(Collection $rows, int $previousTermId, int $currentTermId): array
    {
        $levelsByTerm = [];
        $testLevelsByTerm = [];

        foreach ($rows as $row) {
            $term = match ((int) $row->term_id) {
                $previousTermId => 'previous',
                $currentTermId => 'current',
                default => null,
            };

            if ($term === null || $row->level === null) {
                continue;
            }

            $group = (string) $row->is_pwd === '1' ? 'cwsn' : 'normal';
            $indicator = in_array((int) $row->test_id, [18, 33], true) ? 'health' : 'fitness';
            $className = (string) $row->class_name;
            $levelsByTerm[$className][$group][$term][$indicator][$row->level] =
                ($levelsByTerm[$className][$group][$term][$indicator][$row->level] ?? 0) + (int) $row->result_count;

            if ($indicator === 'fitness') {
                $testLevelsByTerm[$className][$group][(int) $row->test_id][$term][$row->level] =
                    ($testLevelsByTerm[$className][$group][(int) $row->test_id][$term][$row->level] ?? 0) + (int) $row->result_count;
            }
        }

        $changes = [];

        foreach ($levelsByTerm as $className => $groups) {
            foreach ($groups as $group => $terms) {
                $previous = $this->summarizeLevels($terms['previous'] ?? []);
                $current = $this->summarizeLevels($terms['current'] ?? []);

                foreach (['health', 'fitness'] as $indicator) {
                    $changes[$className][$group][$indicator] = $previous[$indicator] !== null && $current[$indicator] !== null
                        ? round($current[$indicator] - $previous[$indicator], 1)
                        : null;
                }

                foreach ($testLevelsByTerm[$className][$group] ?? [] as $testId => $testTerms) {
                    $previousTest = $this->summarizeLevels(['fitness' => $testTerms['previous'] ?? []])['fitness'];
                    $currentTest = $this->summarizeLevels(['fitness' => $testTerms['current'] ?? []])['fitness'];
                    $changes[$className][$group]['fitness_tests'][$testId] = $previousTest !== null && $currentTest !== null
                        ? round($currentTest - $previousTest, 1)
                        : null;
                }
            }
        }

        return $changes;
    }

    /**
     * School-wide healthy and target-zone rates for each student group, across every class.
     *
     * @param  array<string, array<string, array<string, array<string, int>>>>  $classLevels
     * @return array{normal: array{health: ?float, fitness: ?float}, cwsn: array{health: ?float, fitness: ?float}}
     */
    private function classPerformanceAverages(array $classLevels): array
    {
        $groupLevels = ['normal' => [], 'cwsn' => []];

        foreach ($classLevels as $groups) {
            foreach (array_keys($groupLevels) as $group) {
                foreach ($groups[$group] ?? [] as $indicator => $levels) {
                    foreach ($levels as $level => $count) {
                        $groupLevels[$group][$indicator][$level] = ($groupLevels[$group][$indicator][$level] ?? 0) + $count;
                    }
                }
            }
        }

        return array_map(function (array $levels): array {
            $summary = $this->summarizeLevels($levels);

            return ['health' => $summary['health'], 'fitness' => $summary['fitness']];
        }, $groupLevels);
    }

    /**
     * Keep the levels that have results, in display order.
     *
     * @param  array<string, int>  $counts
     * @param  array<int, string>  $order
     * @return array<string, int>
     */
    private function orderLevelCounts(array $counts, array $order): array
    {
        $ordered = [];

        foreach ($order as $level) {
            if (($counts[$level] ?? 0) > 0) {
                $ordered[$level] = (int) $counts[$level];
            }
        }

        return $ordered;
    }

    /**
     * Assessment status counts and percentages for one student group, out of the group's registered students.
     *
     * @return array{registered: int, completed: int, ongoing: int, yet_to_start: int, completed_percentage: float, ongoing_percentage: float, yet_to_start_percentage: float}
     */
    private function assessmentGroupSummary(object $assessment, string $group): array
    {
        $registered = (int) $assessment->{$group.'_registered'};
        $completed = (int) $assessment->{$group.'_completed'};
        $ongoing = (int) $assessment->{$group.'_ongoing'};
        $yetToStart = (int) $assessment->{$group.'_yet_to_start'};

        return [
            'registered' => $registered,
            'completed' => $completed,
            'ongoing' => $ongoing,
            'yet_to_start' => $yetToStart,
            'completed_percentage' => $this->percentage($completed, $registered),
            'ongoing_percentage' => $this->percentage($ongoing, $registered),
            'yet_to_start_percentage' => $this->percentage($yetToStart, $registered),
        ];
    }

    /**
     * Summarize fitness level counts for the skill level distribution.
     *
     * Only L1–L7 results are in the sample, and L5–L7 is the target zone. L0, L8 and N.A. results fall outside the
     * benchmark range, so they are counted separately and kept out of the percentages.
     *
     * @param  array<string, int>  $levelCounts
     * @return array{levels: array<string, float>, level_counts: array<string, int>, target_count: int, target_percentage: float, sample_size: int, below_range: int, above_range: int, not_benchmarked: int}
     */
    private function summarizeFitnessLevelCounts(array $levelCounts): array
    {
        // $benchmarkedLevels = ['L0', 'L1', 'L2', 'L3', 'L4', 'L5', 'L6', 'L7', 'L8'];
        $benchmarkedLevels = ['L1', 'L2', 'L3', 'L4', 'L5', 'L6', 'L7'];
        $benchmarkedCounts = array_intersect_key($levelCounts, array_flip($benchmarkedLevels));
        $sampleSize = array_sum($benchmarkedCounts);
        $targetCount = array_sum(array_intersect_key($benchmarkedCounts, array_flip(['L5', 'L6', 'L7'])));
        $levelPercentages = [];
        $benchmarkedLevelCounts = [];

        foreach ($benchmarkedLevels as $level) {
            $benchmarkedLevelCounts[$level] = (int) ($levelCounts[$level] ?? 0);
            $levelPercentages[$level] = $this->percentage($benchmarkedLevelCounts[$level], $sampleSize);
        }

        return [
            'levels' => $levelPercentages,
            'level_counts' => $benchmarkedLevelCounts,
            'target_count' => $targetCount,
            'target_percentage' => $this->percentage($targetCount, $sampleSize),
            'sample_size' => $sampleSize,
            'below_range' => (int) ($levelCounts['L0'] ?? 0),
            'above_range' => (int) ($levelCounts['L8'] ?? 0),
            'not_benchmarked' => (int) ($levelCounts['N.A.'] ?? 0),
        ];
    }

    /**
     * Gender and disability category breakdown of the school's CWSN students, for the CWSN overview card.
     *
     * @return array{gender: array{boys: int, girls: int, other: int}, disability: array{categories: array<int, array{name: string, count: int, types: array<int, array{name: string, count: int}>}>, unmapped: int}}
     */
    private function cwsnStudentProfile(int $schoolId, string $academicYear): array
    {
        $cwsnStudents = DB::table('students as student')
            ->where('student.school_id', $schoolId)
            ->where('student.academic_year', $academicYear)
            ->whereIn('student.status', ['active', 'promoted'])
            ->where('student.is_pwd', '1');

        $gender = (clone $cwsnStudents)
            ->selectRaw("
                SUM(CASE WHEN LOWER(student.gender) IN ('male', 'boy', 'boys') THEN 1 ELSE 0 END) as boys,
                SUM(CASE WHEN LOWER(student.gender) IN ('female', 'girl', 'girls') THEN 1 ELSE 0 END) as girls,
                COUNT(*) as total
            ")
            ->first();

        $disabilityRows = (clone $cwsnStudents)
            ->leftJoin('student_rpwd_mapping as mapping', 'mapping.student_id', '=', 'student.id')
            ->leftJoin('pwd_types as type', 'type.id', '=', 'mapping.pwd_type_id')
            ->leftJoin('pwd_categories as category', 'category.id', '=', 'type.pwd_cat_id')
            ->select('student.id as student_id', 'category.disability_category as category_name', 'type.disability_type as type_name')
            ->get();

        return [
            'gender' => [
                'boys' => (int) ($gender->boys ?? 0),
                'girls' => (int) ($gender->girls ?? 0),
                'other' => max(0, (int) ($gender->total ?? 0) - (int) ($gender->boys ?? 0) - (int) ($gender->girls ?? 0)),
            ],
            'disability' => $this->summarizeCwsnDisabilities($disabilityRows),
        ];
    }

    /**
     * Count distinct students per disability category and per disability type, largest first.
     *
     * A student with several disability types is counted once in each of their categories and types.
     * Students with no recorded disability type are counted as unmapped.
     *
     * @param  Collection<int, object{student_id: int|string, category_name: ?string, type_name: ?string}>  $rows
     * @return array{categories: array<int, array{name: string, count: int, types: array<int, array{name: string, count: int}>}>, unmapped: int}
     */
    private function summarizeCwsnDisabilities(Collection $rows): array
    {
        $categoryStudents = [];
        $typeStudents = [];
        $mappedStudents = [];
        $allStudents = [];

        foreach ($rows as $row) {
            $studentId = (int) $row->student_id;
            $allStudents[$studentId] = true;

            if (blank($row->category_name) || blank($row->type_name)) {
                continue;
            }

            $categoryName = trim((string) $row->category_name);
            $typeName = trim((string) $row->type_name);
            $mappedStudents[$studentId] = true;
            $categoryStudents[$categoryName][$studentId] = true;
            $typeStudents[$categoryName][$typeName][$studentId] = true;
        }

        $categories = [];

        foreach ($categoryStudents as $categoryName => $students) {
            $types = [];

            foreach ($typeStudents[$categoryName] as $typeName => $typeStudentIds) {
                $types[] = ['name' => $typeName, 'count' => count($typeStudentIds)];
            }

            usort($types, fn (array $first, array $second): int => [$second['count'], $first['name']] <=> [$first['count'], $second['name']]);
            $categories[] = ['name' => $categoryName, 'count' => count($students), 'types' => $types];
        }

        usort($categories, fn (array $first, array $second): int => [$second['count'], $first['name']] <=> [$first['count'], $second['name']]);

        return [
            'categories' => $categories,
            'unmapped' => count($allStudents) - count($mappedStudents),
        ];
    }

    /**
     * List the CWSN tests that have fitness benchmarks, for the CWSN fitness indicator filter.
     *
     * @param  array<int, int>  $testIds
     * @return array<int, array{id: int, name: string}>
     */
    private function cwsnFitnessTestOptions(array $testIds): array
    {
        return DB::table('skill_reports as sr')
            ->join('TestTypeMaster as test_type', 'test_type.TestTypeID', '=', 'sr.TestTypeMasterID')
            ->join('cwsn_fitness_benchmarks as benchmark', 'benchmark.test_type_id', '=', 'test_type.TestTypeID')
            ->whereIn('sr.id', $testIds)
            ->select('sr.id', 'sr.skill_name')
            ->distinct()
            ->orderBy('sr.skill_name')
            ->get()
            ->map(fn (object $test): array => [
                'id' => (int) $test->id,
                'name' => (string) $test->skill_name,
            ])
            ->values()
            ->all();
    }

    /**
     * Turn a stored CWSN score into one number for benchmarking.
     *
     * Two-sided tests (Shoulder Stretch, Back Saver Sit and Reach, Modified Apley) are stored as "left | right",
     * with P/F for pass/fail. The weaker (lower) side is used, so a student reaches a zone only when both sides do.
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
     * The school's whole-year result rate for one indicator, or a null rate when it has no results.
     *
     * @return array{percentage: ?float, positive: int, sample_size: int}
     */
    private function comparisonRate(int $positive, int $total): array
    {
        return [
            'percentage' => $total > 0 ? $this->percentage($positive, $total) : null,
            'positive' => $positive,
            'sample_size' => $total,
        ];
    }

    /**
     * TOP PERFORMERS (added 21-12-2026): every regular student's fitness results with an estimated percentile,
     * read once and shared by the Top performers section and the Class detail toppers.
     *
     * Each result gets its percentile from FitnessPercentileCalculator, using the student's age on the test date
     * and their gender. One result is kept per student, test and term (the latest). CWSN students are left out:
     * their tests have no percentile cut-offs.
     *
     * @param  Collection<int, object>  $terms
     * @return array{term_ids: array<int, int>, term_options: array<int, array{key: string, label: string}>, students: array<int, array{name: string, class_name: string, group: string, gender: string, results: array<int, array<int, array{name: string, score: string, level: string, percentile: float, age: ?int}>>}>}
     */
    private function percentileResults(int $schoolId, string $academicYear, Collection $terms): array
    {
        $orderedTerms = $terms->sortBy('term_start_date')->values();
        $termIds = $orderedTerms->pluck('id')->map(fn ($id): int => (int) $id)->all();
        // YEAR LABEL (22-12-2026): the first Term option names the academic year picked at the top of the dashboard
        // (e.g. "2025-2026 (all terms)") instead of the fixed text "Whole academic year".
        $termOptions = [['key' => 'all', 'label' => $academicYear.' (all terms)']];
        $termNameCounts = $orderedTerms->countBy(fn (object $term): string => (string) $term->term_name)->all();

        foreach ($orderedTerms as $term) {
            $label = (string) $term->term_name;

            // Two terms with the same name (e.g. "Full-Term") are told apart by their start month.
            if (($termNameCounts[$label] ?? 0) > 1 && $term->term_start_date) {
                $label .= ' ('.Carbon::parse($term->term_start_date)->format('M Y').')';
            }

            $termOptions[] = ['key' => 'term-'.(int) $term->id, 'label' => $label];
        }

        $rows = $termIds === []
            ? collect()
            : DB::table('SeniorTestResults as r')
                ->join('students as s', 's.id', '=', 'r.StudentID')
                ->leftJoin('class as c', 'c.id', '=', 's.class_id')
                ->where('r.SchoolID', $schoolId)
                ->where('s.school_id', $schoolId)
                ->where('s.academic_year', $academicYear)
                ->whereIn('s.status', ['active', 'promoted'])
                ->where('s.is_pwd', '0')
                ->whereIn('r.TermId', $termIds)
                ->whereIn('r.TestTypeID', array_keys(self::PERCENTILE_TESTS))
                ->whereIn('r.level', ['L0', 'L1', 'L2', 'L3', 'L4', 'L5', 'L6', 'L7'])
                ->orderBy('r.ResultId')
                ->select(
                    's.id as student_id',
                    // CONSISTENT PERFORMERS (21-12-2026): the uid links a promoted student's rows across years
                    's.student_uid',
                    's.student_name',
                    's.gender',
                    's.dob',
                    DB::raw('COALESCE(c.name, CONCAT("Class ", s.class_id)) as class_name'),
                    'r.TermId as term_id',
                    'r.TestTypeID as test_id',
                    'r.Score as score',
                    'r.level',
                    'r.CreatedOnDevice as tested_on_device',
                    'r.created_at as tested_at'
                )
                ->get();

        $calculator = $rows->isEmpty() ? null : FitnessPercentileCalculator::fromDatabase();
        $students = [];

        // One result per student, test and term: rows come oldest first, so a later result replaces an earlier one.
        foreach ($rows as $row) {
            $gender = $this->genderKey($row->gender ?? null);
            $grade = $this->classGrade((string) $row->class_name);

            if ($gender === null || $grade === null || $grade < 1 || $grade > 12 || ! is_numeric($row->score)) {
                continue;
            }

            $testedAt = $row->tested_on_device ?: $row->tested_at;
            $age = $row->dob && $testedAt
                ? (int) Carbon::parse($row->dob)->diffInYears(Carbon::parse($testedAt))
                : null;
            $testId = (int) $row->test_id;
            $percentile = $calculator?->percentile($testId, (float) $row->score, (string) $row->level, $age, $gender);

            if ($percentile === null) {
                continue;
            }

            $studentId = (int) $row->student_id;
            $students[$studentId] ??= [
                // CONSISTENT PERFORMERS (21-12-2026): same uid in every academic year of the student
                'uid' => (string) $row->student_uid,
                'name' => (string) $row->student_name,
                'class_name' => (string) $row->class_name,
                'group' => $grade <= 3 ? 'junior' : 'senior',
                'gender' => $gender,
                'results' => [],
            ];
            $students[$studentId]['results'][$testId][(int) $row->term_id] = [
                'name' => self::PERCENTILE_TESTS[$testId]['name'],
                'score' => $this->formatValue((int) round((float) $row->score), self::PERCENTILE_TESTS[$testId]['unit']),
                'level' => (string) $row->level,
                'percentile' => $percentile,
                'age' => $age,
            ];
        }

        return ['term_ids' => $termIds, 'term_options' => $termOptions, 'students' => $students];
    }

    /**
     * TOP PERFORMERS (added 21-12-2026): one student's average percentile over the fitness tests of their class
     * (5 for Classes 4–12, 2 for Classes 1–3), or null when any of those tests has no result. For the whole year
     * ("all"), each test's result comes from the latest term that has one; otherwise from the given term.
     *
     * @param  array{name: string, class_name: string, group: string, gender: string, results: array<int, array<int, array<string, mixed>>>}  $student
     * @param  array<int, int>  $termIds  the academic year's term ids, oldest first
     * @return array{name: string, class_name: string, age: ?int, percentile: float, level: string, tests: array<int, array{name: string, score: string, level: string, percentile: float}>, rank: int}|null
     */
    private function averagePercentile(array $student, string $termKey, array $termIds): ?array
    {
        $tests = $student['group'] === 'junior' ? self::LOWER_CLASS_FITNESS_TESTS : self::UPPER_CLASS_FITNESS_TESTS;
        $testResults = [];

        foreach ($tests as $testId) {
            $byTerm = $student['results'][$testId] ?? [];
            $result = null;

            if ($termKey === 'all') {
                foreach (array_reverse($termIds) as $termId) {
                    if (isset($byTerm[$termId])) {
                        $result = $byTerm[$termId];
                        break;
                    }
                }
            } else {
                $result = $byTerm[(int) substr($termKey, 5)] ?? null;
            }

            if ($result === null) {
                return null;
            }

            $testResults[] = $result;
        }

        $average = round(array_sum(array_column($testResults, 'percentile')) / count($testResults), 1);
        $ages = array_filter(array_column($testResults, 'age'), fn (?int $age): bool => $age !== null);

        return [
            'name' => $student['name'],
            'class_name' => $student['class_name'],
            'age' => $ages === [] ? null : max($ages),
            'percentile' => $average,
            'level' => FitnessPercentileCalculator::levelForPercentile($average),
            'tests' => array_map(fn (array $result): array => [
                'name' => $result['name'],
                'score' => $result['score'],
                'level' => $result['level'],
                'percentile' => $result['percentile'],
            ], $testResults),
            'rank' => 0,
        ];
    }

    /**
     * TOP PERFORMERS (added 21-12-2026): the school's best boys and girls by average fitness percentile,
     * for all classes together, Junior (Classes 1–3) and Senior (Classes 4–12), for the whole academic
     * year and for each term.
     *
     * A student is ranked only with a percentile for every fitness test their class takes. Percentiles compare
     * each student with children of their own age and gender, so "All classes" ranks juniors and seniors
     * together. Students with the same average share a rank (1, 1, 3).
     *
     * @param  array{term_ids: array<int, int>, term_options: array<int, array{key: string, label: string}>, students: array<int, array<string, mixed>>}  $percentileResults
     * @return array{size: int, terms: array<int, array{key: string, label: string}>, groups: array<string, array{label: string, tests: array<int, string>, terms: array<string, array<string, array{ranked: int, students: array<int, array<string, mixed>>}>>}>}
     */
    private function topPerformers(array $percentileResults): array
    {
        $termIds = $percentileResults['term_ids'];
        $termOptions = $percentileResults['term_options'];
        $groupDetails = [
            'all' => ['label' => 'All classes', 'tests' => []],
            'junior' => ['label' => 'Junior (Classes 1–3)', 'tests' => self::LOWER_CLASS_FITNESS_TESTS],
            'senior' => ['label' => 'Senior (Classes 4–12)', 'tests' => self::UPPER_CLASS_FITNESS_TESTS],
        ];
        $candidates = [];

        foreach ($termOptions as $option) {
            foreach (array_keys($groupDetails) as $groupKey) {
                $candidates[$groupKey][$option['key']] = ['boys' => [], 'girls' => []];
            }

            foreach ($percentileResults['students'] as $student) {
                $average = $this->averagePercentile($student, $option['key'], $termIds);

                if ($average !== null) {
                    $candidates[$student['group']][$option['key']][$student['gender']][] = $average;
                    $candidates['all'][$option['key']][$student['gender']][] = $average;
                }
            }
        }

        $groups = [];

        foreach ($groupDetails as $groupKey => $group) {
            $groupTerms = [];

            foreach ($termOptions as $option) {
                foreach ($candidates[$groupKey][$option['key']] as $gender => $genderStudents) {
                    $ranked = $this->rankByPercentile($genderStudents);

                    $groupTerms[$option['key']][$gender] = [
                        'ranked' => count($ranked),
                        'students' => array_slice($ranked, 0, self::TOP_PERFORMERS_SIZE),
                    ];
                }
            }

            $groups[$groupKey] = [
                'label' => $group['label'],
                'tests' => array_map(fn (int $testId): string => self::PERCENTILE_TESTS[$testId]['name'], $group['tests']),
                'terms' => $groupTerms,
            ];
        }

        // Only terms with ranked students are offered; with one such term, "Whole academic year" already shows it.
        $termsWithStudents = array_values(array_filter($termOptions, function (array $option) use ($groups): bool {
            foreach ($groups as $group) {
                foreach ($group['terms'][$option['key']] ?? [] as $genderList) {
                    if ($genderList['ranked'] > 0) {
                        return true;
                    }
                }
            }

            return false;
        }));
        $termOptions = count($termsWithStudents) > 2 ? $termsWithStudents : [$termOptions[0]];
        $keptKeys = array_column($termOptions, 'key');

        foreach ($groups as &$group) {
            $group['terms'] = array_intersect_key($group['terms'], array_flip($keptKeys));
        }

        unset($group);

        return [
            'size' => self::TOP_PERFORMERS_SIZE,
            'terms' => $termOptions,
            'groups' => $groups,
        ];
    }

    /**
     * CONSISTENT PERFORMERS, CROSS-YEAR (added 21-12-2026): each student's fitness percentiles on one timeline
     * of terms that reaches back into the 2 previous academic years, so a school with one "Full-Term" a year can
     * still compare a student's last year with this year.
     *
     * Promotion gives a student a new row (and id) each year with the same student_uid, so the rows are linked by
     * school and student_uid. Every term keeps the class the student was in at the time, as that class decides
     * which tests count (2 for Classes 1–3, 5 for Classes 4–12). Only students with a row in the selected year are
     * kept; a student_uid found on two rows of the same year is skipped, as it can't be told which row is whose.
     *
     * @param  Collection<int, object>  $terms  the selected year's terms
     * @param  array{term_ids: array<int, int>, term_options: array<int, array{key: string, label: string}>, students: array<int, array<string, mixed>>}  $currentResults  percentileResults() of the selected year
     * @return array{academic_year: string, terms: array<int, array{label: string, academic_year: string}>, students: array<string, array{name: string, class_name: string, group: string, gender: string, terms: array<int, array{group: string, class_name: string, results: array<int, array<string, mixed>>}>}>}
     */
    private function consistencyResults(int $schoolId, string $academicYear, Collection $terms, array $currentResults): array
    {
        $startYear = (int) substr($academicYear, 0, 4);
        $earlierYears = $startYear > 0
            ? [($startYear - 2).'-'.($startYear - 1), ($startYear - 1).'-'.$startYear]
            : [];
        $earlierTerms = $earlierYears === []
            ? collect()
            : DB::table('term_masters')
                ->select('id', 'term_name', 'academic_year', 'term_start_date', 'term_end_date')
                ->where('school_id', $schoolId)
                ->whereIn('academic_year', $earlierYears)
                ->get();

        // The earlier years' results, read the same way as the selected year's.
        $yearResults = [$academicYear => $currentResults];

        foreach ($earlierYears as $year) {
            $yearTerms = $earlierTerms->where('academic_year', $year)->values();

            if ($yearTerms->isNotEmpty()) {
                $yearResults[$year] = $this->percentileResults($schoolId, $year, $yearTerms);
            }
        }

        // One timeline of terms, oldest first, and each student's terms linked across years by student_uid.
        $timelineTerms = $this->timelineTerms($terms
            ->map(fn (object $term): object => (object) [...(array) $term, 'academic_year' => $term->academic_year ?? $academicYear])
            ->concat($earlierTerms));
        $students = $this->linkStudentYears($yearResults, $academicYear);

        return [
            'academic_year' => $academicYear,
            'terms' => $timelineTerms,
            'students' => $students,
        ];
    }

    /**
     * CONSISTENT PERFORMERS, CROSS-YEAR (added 21-12-2026): the school's terms of several years in one list, oldest
     * first, keyed by term id. Each label carries its year ("Full-Term 2025-26"); two terms with the same name in one
     * year also get their start month ("Full-Term 2026-27 (Apr)").
     *
     * @param  Collection<int, object>  $terms  term_masters rows with academic_year
     * @return array<int, array{label: string, academic_year: string}>
     */
    private function timelineTerms(Collection $terms): array
    {
        $timeline = $terms->sortBy('term_start_date')->values();
        $nameCounts = $timeline->countBy(fn (object $term): string => $term->academic_year.'|'.$term->term_name)->all();
        $timelineTerms = [];

        foreach ($timeline as $term) {
            $year = (string) $term->academic_year;
            $label = $term->term_name.' '.substr($year, 0, 5).substr($year, -2);

            if (($nameCounts[$year.'|'.$term->term_name] ?? 0) > 1 && $term->term_start_date) {
                $label .= ' ('.Carbon::parse($term->term_start_date)->format('M').')';
            }

            $timelineTerms[(int) $term->id] = ['label' => $label, 'academic_year' => $year];
        }

        return $timelineTerms;
    }

    /**
     * CONSISTENT PERFORMERS, CROSS-YEAR (added 21-12-2026): links each student's rows of different academic years by
     * student_uid (promotion makes a new row with the same uid), keeping per term the class the student was in.
     * Only students with a row in the selected year are kept; a student_uid on two rows of the same year is skipped.
     *
     * @param  array<string, array{students: array<int, array<string, mixed>>}>  $yearResults  percentileResults() by academic year
     * @return array<string, array{name: string, class_name: string, group: string, gender: string, terms: array<int, array{group: string, class_name: string, results: array<int, array<string, mixed>>}>}>
     */
    private function linkStudentYears(array $yearResults, string $academicYear): array
    {
        // student_uids that appear on more than one row in the same year can't be linked safely.
        $rowsPerUid = [];

        foreach ($yearResults as $year => $results) {
            foreach ($results['students'] as $student) {
                $rowsPerUid[$year][$student['uid']] = ($rowsPerUid[$year][$student['uid']] ?? 0) + 1;
            }
        }

        $students = [];

        foreach ($yearResults as $year => $results) {
            foreach ($results['students'] as $student) {
                $uid = $student['uid'];

                if ($uid === '' || $rowsPerUid[$year][$uid] > 1) {
                    continue;
                }

                foreach ($student['results'] as $testId => $byTerm) {
                    foreach ($byTerm as $termId => $result) {
                        $students[$uid]['terms'][$termId]['group'] = $student['group'];
                        $students[$uid]['terms'][$termId]['class_name'] = $student['class_name'];
                        $students[$uid]['terms'][$termId]['results'][$testId] = $result;
                    }
                }

                // The selected year's row gives the name, current class and gender shown in the lists.
                if ($year === $academicYear) {
                    $students[$uid] += [
                        'name' => $student['name'],
                        'class_name' => $student['class_name'],
                        'group' => $student['group'],
                        'gender' => $student['gender'],
                    ];
                }
            }
        }

        return array_filter($students, fn (array $student): bool => isset($student['name']));
    }

    /**
     * CONSISTENT PERFORMERS (added 21-12-2026; cross-year 21-12-2026): the school's boys and girls who stayed strong
     * in every one of the compared terms. COMBINED LIST (22-12-2026): one list per Terms option with every ranked student,
     * each with a rank for every Classes (all, junior, senior) x Gender (all, boys, girls) filter.
     *
     * The terms come from consistencyResults(): from all the terms with complete results on the school's timeline
     * (the default) down to the last 2 (changed 22-12-2026; before, only the last 2 or 3),
     * which can reach into earlier academic years, but the newest one must be in the selected year. A student
     * qualifies only with a percentile for every fitness test of the class they were in, in each of those terms.
     * Students are ranked by their lowest term average percentile, so one good term is not enough; the average over
     * the terms breaks ties, and students level on both share a rank (1, 1, 3). The Classes filter uses the student's
     * current class. CWSN students are left out, as in Top performers.
     *
     * @param  array{academic_year: string, terms: array<int, array{label: string, academic_year: string}>, students: array<string, array<string, mixed>>}  $consistencyResults
     * @return array{ranked: bool, default_window: ?string, groups: array<string, string>, windows: array<int, array{key: string, label: string, terms: array<int, string>}>, lists: array<string, array{counts: array<string, int>, students: array<int, array<string, mixed>>}>}
     */
    private function consistentPerformers(array $consistencyResults): array
    {
        $timelineTerms = $consistencyResults['terms'];
        $groupLabels = [
            'all' => 'All classes',
            'junior' => 'Junior (Classes 1–3)',
            'senior' => 'Senior (Classes 4–12)',
        ];

        // Each student's average percentile in every term where they took all the tests of the class they were in.
        $termAverages = [];
        $termsWithResults = [];

        foreach ($consistencyResults['students'] as $uid => $student) {
            foreach ($student['terms'] as $termId => $term) {
                $average = $this->averagePercentile([
                    'name' => $student['name'],
                    'class_name' => $term['class_name'],
                    'group' => $term['group'],
                    'gender' => $student['gender'],
                    'results' => array_map(fn (array $result): array => [$termId => $result], $term['results']),
                ], 'term-'.$termId, [$termId]);

                if ($average !== null) {
                    $termAverages[$uid][$termId] = $average + ['group' => $term['group']];
                    $termsWithResults[$termId] = true;
                }
            }
        }

        // Terms with complete results, oldest first. The newest must be in the selected year, or nothing is shown.
        $completeTerms = array_values(array_filter(
            array_keys($timelineTerms),
            fn (int $termId): bool => isset($termsWithResults[$termId])
        ));
        $newestTerm = $completeTerms === [] ? null : end($completeTerms);
        $windows = [];

        if ($newestTerm !== null && $timelineTerms[$newestTerm]['academic_year'] === $consistencyResults['academic_year']) {
            // ALL TERMS (22-12-2026): one option per length, longest first: every complete term up to the selected year
            // ("All 3 terms"), then "Last 2 terms"; before, only the last 2 and the last 3 terms were offered.
            for ($termCount = count($completeTerms); $termCount >= 2; $termCount--) {
                $windowTerms = array_slice($completeTerms, -$termCount);
                $windows[] = [
                    'key' => (string) $termCount,
                    // YEAR LABEL (22-12-2026): the option names the selected academic year, e.g. "Last 2 terms (up to 2026-2027)".
                    'label' => ($termCount === count($completeTerms) ? 'All ' : 'Last ').$termCount.' terms (up to '.$consistencyResults['academic_year'].')',
                    'term_ids' => $windowTerms,
                    'terms' => array_map(fn (int $termId): string => $timelineTerms[$termId]['label'], $windowTerms),
                ];
            }
        }

        // COMBINED LIST (22-12-2026): one list per Terms option with every ranked student, boys and girls together
        // (before: top 5 boys and top 5 girls per class range). Each student carries a rank for each Classes x Gender
        // filter ("all-all", "senior-girls", ...), so the page filters rows without a list per filter.
        $lists = [];

        foreach ($windows as $window) {
            $candidates = [];

            foreach ($consistencyResults['students'] as $uid => $student) {
                $averages = array_map(fn (int $termId): ?array => $termAverages[$uid][$termId] ?? null, $window['term_ids']);

                // Missing a class test in any term of the window: not ranked.
                if (in_array(null, $averages, true)) {
                    continue;
                }

                $percentiles = array_column($averages, 'percentile');
                $ages = array_filter(array_column($averages, 'age'), fn (?int $age): bool => $age !== null);
                $candidates[(string) $uid] = [
                    'uid' => (string) $uid,
                    'name' => $student['name'],
                    'class_name' => $student['class_name'],
                    'gender' => $student['gender'],
                    'group' => $student['group'],
                    'age' => $ages === [] ? null : max($ages),
                    'terms' => $percentiles,
                    // The class the student was in for each term, e.g. Class 1 last year and Class 2 this year
                    'term_classes' => array_column($averages, 'class_name'),
                    // Moved from Class 3 to Class 4 within the window: the terms were measured on different tests
                    'tests_changed' => count(array_unique(array_column($averages, 'group'))) > 1,
                    'change' => round(end($percentiles) - $percentiles[0], 1),
                    'lowest' => min($percentiles),
                    'average' => round(array_sum($percentiles) / count($percentiles), 1),
                    'level' => FitnessPercentileCalculator::levelForPercentile(min($percentiles)),
                    'rank' => 0,
                    'ranks' => [],
                ];
            }

            $counts = [];

            foreach (array_keys($groupLabels) as $groupKey) {
                foreach (['all', 'boys', 'girls'] as $gender) {
                    $filterKey = $groupKey.'-'.$gender;
                    $ranked = $this->rankByConsistency(array_values(array_filter(
                        $candidates,
                        fn (array $candidate): bool => ($groupKey === 'all' || $candidate['group'] === $groupKey)
                            && ($gender === 'all' || $candidate['gender'] === $gender)
                    )));
                    $counts[$filterKey] = count($ranked);

                    foreach ($ranked as $rankedStudent) {
                        $candidates[$rankedStudent['uid']]['ranks'][$filterKey] = $rankedStudent['rank'];
                    }
                }
            }

            // Every ranked student, in the order of the "All classes, All students" ranking.
            $students = array_values($candidates);
            usort($students, fn (array $first, array $second): int => $first['ranks']['all-all'] <=> $second['ranks']['all-all']
                ?: strcasecmp($first['name'], $second['name']));

            foreach ($students as &$listed) {
                $listed['rank'] = $listed['ranks']['all-all'];
            }
            unset($listed);

            $lists[$window['key']] = ['counts' => $counts, 'students' => $students];
        }

        // The Classes filter is offered only when both Junior and Senior have ranked students in some Terms option.
        $groups = ['all' => $groupLabels['all']];

        foreach (['junior', 'senior'] as $groupKey) {
            foreach ($lists as $list) {
                if ($list['counts'][$groupKey.'-all'] > 0) {
                    $groups[$groupKey] = $groupLabels[$groupKey];

                    break;
                }
            }
        }

        if (count($groups) < 3) {
            $groups = ['all' => $groupLabels['all']];
        }

        // ALL TERMS (22-12-2026): the page opens on "All terms"; when no one is ranked there, on the longest option
        // that ranks someone, so the section does not open empty while shorter comparisons have students.
        $defaultWindow = $windows[0]['key'] ?? null;

        foreach ($windows as $window) {
            if ($lists[$window['key']]['counts']['all-all'] > 0) {
                $defaultWindow = $window['key'];

                break;
            }
        }

        return [
            'ranked' => array_sum(array_map(fn (array $list): int => $list['counts']['all-all'], $lists)) > 0,
            'default_window' => $defaultWindow,
            'groups' => $groups,
            'windows' => array_map(fn (array $window): array => [
                'key' => $window['key'],
                'label' => $window['label'],
                'terms' => $window['terms'],
            ], $windows),
            'lists' => $lists,
        ];
    }

    /**
     * CONSISTENT PERFORMERS (added 21-12-2026): students sorted best first by their lowest term percentile, then
     * by their average over the terms, each with a competition rank (1, 1, 3). Names only order students who
     * share a rank.
     *
     * @param  array<int, array<string, mixed>>  $students
     * @return array<int, array<string, mixed>>
     */
    private function rankByConsistency(array $students): array
    {
        usort($students, fn (array $first, array $second): int => ($second['lowest'] <=> $first['lowest'])
            ?: ($second['average'] <=> $first['average'])
            ?: strcasecmp($first['name'], $second['name']));

        foreach ($students as $position => &$student) {
            $previous = $students[$position - 1] ?? null;
            $student['rank'] = $previous !== null && $student['lowest'] === $previous['lowest'] && $student['average'] === $previous['average']
                ? $previous['rank']
                : $position + 1;
        }

        unset($student);

        return $students;
    }

    /**
     * TOP PERFORMERS (added 21-12-2026): students sorted best first by average percentile, each with a
     * competition rank (1, 1, 3). Names only order students who share a rank.
     *
     * @param  array<int, array<string, mixed>>  $students
     * @return array<int, array<string, mixed>>
     */
    private function rankByPercentile(array $students): array
    {
        usort($students, fn (array $first, array $second): int => ($second['percentile'] <=> $first['percentile'])
            ?: strcasecmp($first['name'], $second['name']));

        foreach ($students as $position => &$student) {
            $student['rank'] = $position > 0 && $student['percentile'] === $students[$position - 1]['percentile']
                ? $students[$position - 1]['rank']
                : $position + 1;
        }

        unset($student);

        return $students;
    }

    private function percentage(int $part, int $total): float
    {
        return $total > 0 ? round(($part / $total) * 100, 1) : 0.0;
    }
}
