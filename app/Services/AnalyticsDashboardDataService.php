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
        $classDetails = $this->buildClassDetails(
            $classStudentLevels,
            $studentHealthLevelsByTerm,
            $studentGenders,
            array_flip($termIds)
        );

        $nationalHealthDistribution = $this->nationalHealthDistributionApi->fetchDistribution();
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
     * @param  array<int, array{id: int, name: string, class_name: string, group: string, levels: array<string, array<string, int>>}>  $studentLevels
     * @param  array<int, array<int, array<string, int>>>  $studentHealthLevelsByTerm
     * @param  array<int, ?string>  $studentGenders  Student id => 'boys', 'girls' or null.
     * @param  array<int, int>  $termOrder  Term id => position, earliest term first.
     * @return array{minimum_results: int, groups: array<string, array{school: array<string, ?float>, classes: array<int, array{class_name: string, genders: array<string, array<string, mixed>>}>}>}
     */
    private function buildClassDetails(array $studentLevels, array $studentHealthLevelsByTerm, array $studentGenders, array $termOrder): array
    {
        $countedLevels = array_flip([...self::FITNESS_LEVEL_ORDER, ...self::CWSN_FITNESS_OUTCOME_ORDER]);
        $students = [];

        foreach ($studentLevels as $studentId => $student) {
            $fitnessLevels = array_intersect_key($student['levels']['fitness'] ?? [], $countedLevels);
            $results = array_sum($fitnessLevels);
            $goodResults = ($fitnessLevels['L5'] ?? 0) + ($fitnessLevels['L6'] ?? 0) + ($fitnessLevels['L7'] ?? 0) + ($fitnessLevels['HFZ'] ?? 0);
            $bmiCategory = $this->latestBmiCategory($studentHealthLevelsByTerm[$studentId] ?? [], $termOrder);
            $fitnessLevel = $this->medianFitnessLevel($fitnessLevels);

            $students[$student['group']][$student['class_name']][] = [
                'gender' => $studentGenders[$studentId] ?? null,
                'level' => $fitnessLevel,
                'fit' => $results > 0 && $this->isFitFromLevels($fitnessLevels),
                'bmi' => $bmiCategory,
                'topper' => $results < self::STUDENT_TOPPER_MINIMUM_RESULTS ? null : [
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
                ],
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

    private function percentage(int $part, int $total): float
    {
        return $total > 0 ? round(($part / $total) * 100, 1) : 0.0;
    }
}
