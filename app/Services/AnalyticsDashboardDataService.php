<?php

namespace App\Services;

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

    public function __construct(private NationalHealthDistributionApi $nationalHealthDistributionApi) {}

    /**
     * @param  Collection<int, object>  $terms
     * @return array{
     *     students: array{total: int, normal: int, cwsn: int, boys: int, girls: int},
     *     assessment: array{registered: int, completed: int, ongoing: int, yet_to_start: int, completion_percentage: float, ongoing_percentage: float, yet_to_start_percentage: float, uncategorised: int, groups: array{normal: array{registered: int, completed: int, ongoing: int, yet_to_start: int, completed_percentage: float, ongoing_percentage: float, yet_to_start_percentage: float}, cwsn: array{registered: int, completed: int, ongoing: int, yet_to_start: int, completed_percentage: float, ongoing_percentage: float, yet_to_start_percentage: float}}},
     *     health: array{previous_term: ?string, current_term: ?string, categories: array<int, array{label: string, previous: float, current: float, previous_count: int, current_count: int}>, groups: array<string, array<int, array{label: string, previous: float, current: float, previous_count: int, current_count: int}>>, national_percentages: array<int, float>, national_sample_size: int},
     *     fitness: array{target_percentage: float, categories: array<int, array{key: string, name: string, levels: array<string, float>, target_percentage: float, sample_size: int, student_count: int, level_counts: array<string, int>, below_range: int, above_range: int, not_benchmarked: int}>, tests: array<string, array<int, array{name: string, percentage: float, sample_size: int, student_count: int, below_range: int, above_range: int, not_benchmarked: int, terms: array<int, array{label: string, percentage: float, sample_size: int}>}>>},
     *     fitness_levels: array{previous_term: ?string, current_term: ?string, skills: array<int, string>, counts: array{previous: array<string, array<string, int>>, current: array<string, array<string, int>>}},
     *     cwsn: array{assessed_students: int, enrolled_students: int, test_results: int, outcomes: array<string, float>, categories: array<int, array{key: string, name: string, outcomes: array<string, float>, outcome_counts: array<string, int>, sample_size: int, not_benchmarked: int}>, tests: array<string, array<int, array{name: string, percentage: float, outcomes: array<string, float>, outcome_counts: array<string, int>, sample_size: int, not_benchmarked: int, terms: array<int, array{label: string, percentage: float, sample_size: int}>}>>, fitness_test_options: array<int, array{id: int, name: string}>, profile: array{gender: array{boys: int, girls: int, other: int}, disability: array{categories: array<int, array{name: string, count: int, types: array<int, array{name: string, count: int}>}>, unmapped: int}}},
     *     class_performance: array<int, array{name: string, groups: array<string, array{health: ?float, fitness: ?float, health_level: string, fitness_level: string}>}>,
     *     leaderboard: array<int, array{id: int, name: string, class_name: string, group: string, health: ?float, fitness: ?float, health_level: string, fitness_level: string}>,
     *     activity: array{sessions: int, trainers: int, unique_activities: int, present: int, absent: int, trainers_list: array<int, array{name: string, sessions: int, days_active: int}>, latest: array<int, array{date: string, activity: string, trainer: string, class_name: string, section: string, period: string}>, classes: array<int, array{name: string, section: string, students: int, boys: int, girls: int, sessions: int, present: int}>},
     *     school_comparison: array{health: array{percentage: ?float, sample_size: int}, fitness: array{percentage: ?float, sample_size: int}, cwsn: array{percentage: ?float, sample_size: int}},
     *     geography: array{healthy_percentage: float, needs_improvement_percentage: float, health_risk_percentage: float, sample_size: int, states: array<int, array{name: string, healthy_percentage: float, sample_size: int}>}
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

        $cwsnColumns = [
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
                    s.is_pwd,
                    s.class_id,
                    COALESCE(c.name, CONCAT("Class ", s.class_id)) as class_name,
                    r.TestTypeID as test_id,
                    r.level,
                    COUNT(*) as result_count
                ')
                ->groupBy('s.id', 's.student_name', 's.is_pwd', 's.class_id', 'c.name', 'r.TestTypeID', 'r.level')
                ->orderBy('s.class_id')
                ->get();
        $classLevels = [];
        $studentLevels = [];

        foreach ($performanceRows as $row) {
            $group = (string) $row->is_pwd === '1' ? 'cwsn' : 'normal';
            $indicator = in_array((int) $row->test_id, [18, 33], true) ? 'health' : 'fitness';
            $count = (int) $row->result_count;
            $className = (string) $row->class_name;
            $classLevels[$className][$group][$indicator][$row->level] =
                ($classLevels[$className][$group][$indicator][$row->level] ?? 0) + $count;
            $studentId = (int) $row->student_id;
            $studentLevels[$studentId] ??= [
                'id' => $studentId,
                'name' => (string) $row->student_name,
                'class_name' => $className,
                'group' => $group,
                'levels' => [],
            ];
            $studentLevels[$studentId]['levels'][$indicator][$row->level] =
                ($studentLevels[$studentId]['levels'][$indicator][$row->level] ?? 0) + $count;
        }

        $classPerformance = [];

        foreach ($classLevels as $className => $groups) {
            $classPerformance[] = [
                'name' => $className,
                'groups' => [
                    'normal' => $this->summarizeLevels($groups['normal'] ?? []),
                    'cwsn' => $this->summarizeLevels($groups['cwsn'] ?? []),
                ],
            ];
        }

        $leaderboardCandidates = [];

        foreach ($studentLevels as $student) {
            $scores = $this->summarizeLevels($student['levels']);
            $leaderboardCandidates[] = [
                'id' => $student['id'],
                'name' => $student['name'],
                'class_name' => $student['class_name'],
                'group' => $student['group'],
                'health' => $scores['health'],
                'fitness' => $scores['fitness'],
                'health_level' => $scores['health_level'],
                'fitness_level' => $scores['fitness_level'],
            ];
        }

        $leaderboardById = [];

        foreach (['normal', 'cwsn'] as $group) {
            foreach (['health', 'fitness'] as $indicator) {
                $eligibleStudents = array_values(array_filter(
                    $leaderboardCandidates,
                    fn (array $student): bool => $student['group'] === $group && $student[$indicator] !== null
                ));
                usort($eligibleStudents, fn (array $first, array $second): int => (
                    $second[$indicator] <=> $first[$indicator]
                ) ?: strcasecmp($first['name'], $second['name']));

                foreach (array_slice($eligibleStudents, 0, 5) as $student) {
                    $leaderboardById[$student['id']] = $student;
                }
            }
        }

        $activitySummary = $termIds === []
            ? (object) ['sessions' => 0, 'trainers' => 0, 'unique_activities' => 0, 'present' => 0, 'absent' => 0]
            : DB::table('view_dart')
                ->where('school_id', $schoolId)
                ->whereIn('term_master_id', $termIds)
                ->selectRaw('
                    COUNT(*) as sessions,
                    COUNT(DISTINCT trainer_id) as trainers,
                    COUNT(DISTINCT activity_id) as unique_activities,
                    COALESCE(SUM(present), 0) as present,
                    COALESCE(SUM(absent), 0) as absent
                ')
                ->first();
        $trainerRows = $termIds === []
            ? collect()
            : DB::table('view_dart as activity_record')
                ->join('users as trainer', 'trainer.id', '=', 'activity_record.trainer_id')
                ->where('activity_record.school_id', $schoolId)
                ->whereIn('activity_record.term_master_id', $termIds)
                ->selectRaw('trainer.name, COUNT(*) as sessions, COUNT(DISTINCT activity_record.date) as days_active')
                ->groupBy('trainer.id', 'trainer.name')
                ->orderByDesc('sessions')
                ->limit(10)
                ->get();
        $latestActivities = $termIds === []
            ? collect()
            : DB::table('view_dart as activity_record')
                ->leftJoin('users as trainer', 'trainer.id', '=', 'activity_record.trainer_id')
                ->leftJoin('activity as activity_item', 'activity_item.id', '=', 'activity_record.activity_id')
                ->leftJoin('custom_classes as custom_class', 'custom_class.id', '=', 'activity_record.custm_cls_id')
                ->leftJoin('class as school_class', 'school_class.id', '=', 'custom_class.class_id')
                ->where('activity_record.school_id', $schoolId)
                ->whereIn('activity_record.term_master_id', $termIds)
                ->orderByDesc('activity_record.date')
                ->limit(5)
                ->get([
                    'activity_record.date',
                    'activity_item.title as activity',
                    'trainer.name as trainer',
                    'school_class.name as class_name',
                    'custom_class.section',
                    'activity_record.period',
                ]);
        $classSummaryRows = DB::table('students as s')
            ->leftJoin('custom_classes as custom_class', 'custom_class.id', '=', 's.custom_class_id')
            ->leftJoin('class as school_class', 'school_class.id', '=', 's.class_id')
            ->where('s.school_id', $schoolId)
            ->where('s.academic_year', $academicYear)
            ->whereIn('s.status', ['active', 'promoted'])
            ->selectRaw("
                s.class_id,
                s.custom_class_id,
                COALESCE(school_class.name, CONCAT('Class ', s.class_id)) as class_name,
                COALESCE(custom_class.section, 'All sections') as section,
                COUNT(*) as students,
                SUM(CASE WHEN LOWER(s.gender) IN ('male', 'boy', 'boys') THEN 1 ELSE 0 END) as boys,
                SUM(CASE WHEN LOWER(s.gender) IN ('female', 'girl', 'girls') THEN 1 ELSE 0 END) as girls
            ")
            ->groupBy('s.class_id', 's.custom_class_id', 'school_class.name', 'custom_class.section')
            ->orderBy('s.class_id')
            ->get();
        $classSessionCounts = $termIds === []
            ? collect()
            : DB::table('view_dart')
                ->where('school_id', $schoolId)
                ->whereIn('term_master_id', $termIds)
                ->selectRaw('custm_cls_id, COUNT(*) as sessions, COALESCE(SUM(present), 0) as present')
                ->groupBy('custm_cls_id')
                ->get()
                ->keyBy('custm_cls_id');
        $activityClasses = $classSummaryRows->map(function (object $class) use ($classSessionCounts): array {
            $sessions = $classSessionCounts->get($class->custom_class_id);

            return [
                'name' => (string) $class->class_name,
                'section' => (string) $class->section,
                'students' => (int) $class->students,
                'boys' => (int) $class->boys,
                'girls' => (int) $class->girls,
                'sessions' => (int) ($sessions->sessions ?? 0),
                'present' => (int) ($sessions->present ?? 0),
            ];
        })->all();

        $yearTermIds = DB::table('term_masters')
            ->where('academic_year', $academicYear)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
        $comparisonRows = $yearTermIds === []
            ? collect()
            : DB::table('SeniorTestResults as r')
                ->join('students as s', 's.id', '=', 'r.StudentID')
                ->join('schools as school', 'school.id', '=', 'r.SchoolID')
                ->where('school.status', 1)
                ->whereIn('r.TermId', $yearTermIds)
                ->whereIn('r.TestTypeID', [16, 17, 18, 19, 20, 21, 22, 23, 33])
                ->where('s.is_pwd', '0')
                ->whereIn('r.level', ['UW', 'N', 'OW', 'OB', 'Very Lean', 'Healthy Fitness Zone', 'Needs Improvement', 'Health Risk', 'L1', 'L2', 'L3', 'L4', 'L5', 'L6', 'L7'])
                ->selectRaw('
                    r.SchoolID as school_id,
                    school.region,
                    school.zonename,
                    school.state,
                    r.TestTypeID as test_id,
                    r.level,
                    COUNT(*) as result_count
                ')
                ->groupBy('r.SchoolID', 'school.region', 'school.zonename', 'school.state', 'r.TestTypeID', 'r.level')
                ->get();
        $nationalHealthDistribution = $this->nationalHealthDistributionApi->fetchDistribution();
        $schoolComparisonMetrics = [];
        $stateHealthLevels = [];
        $nationalHealthCounts = [
            'healthy' => 0,
            'needs_improvement' => 0,
            'risk' => 0,
            'total' => 0,
        ];

        foreach ($comparisonRows as $row) {
            $schoolIdValue = (int) $row->school_id;
            $testId = (int) $row->test_id;
            $level = (string) $row->level;
            $count = (int) $row->result_count;
            $indicator = in_array($testId, [18, 33], true) ? 'health' : 'fitness';
            $positive = $indicator === 'health'
                ? in_array($level, ['N', 'Healthy Fitness Zone'], true)
                : in_array($level, ['L5', 'L6', 'L7'], true);

            $schoolComparisonMetrics[$schoolIdValue][$indicator]['total'] =
                ($schoolComparisonMetrics[$schoolIdValue][$indicator]['total'] ?? 0) + $count;
            $schoolComparisonMetrics[$schoolIdValue][$indicator]['positive'] =
                ($schoolComparisonMetrics[$schoolIdValue][$indicator]['positive'] ?? 0) + ($positive ? $count : 0);

            if ($indicator === 'health') {
                $riskCount = in_array($level, ['OB', 'Health Risk'], true) ? $count : 0;
                $needsImprovementCount = in_array($level, ['UW', 'OW', 'Very Lean', 'Needs Improvement'], true) ? $count : 0;
                $nationalHealthCounts['total'] += $count;
                $nationalHealthCounts['healthy'] += $positive ? $count : 0;
                $nationalHealthCounts['needs_improvement'] += $needsImprovementCount;
                $nationalHealthCounts['risk'] += $riskCount;
                if (filled($row->state)) {
                    $stateHealthLevels[$row->state]['total'] = ($stateHealthLevels[$row->state]['total'] ?? 0) + $count;
                    $stateHealthLevels[$row->state]['healthy'] =
                        ($stateHealthLevels[$row->state]['healthy'] ?? 0) + ($positive ? $count : 0);
                }
            }
        }

        $schoolBmiCounts = ['N' => 0, 'total' => 0];

        foreach ($comparisonRows as $row) {
            if ((int) $row->school_id !== $schoolId || (int) $row->test_id !== 18 || ! in_array($row->level, ['UW', 'N', 'OW', 'OB'], true)) {
                continue;
            }

            $schoolBmiCounts['total'] += (int) $row->result_count;
            $schoolBmiCounts['N'] += $row->level === 'N' ? (int) $row->result_count : 0;
        }

        $schoolFitnessMetrics = $schoolComparisonMetrics[$schoolId]['fitness'] ?? ['positive' => 0, 'total' => 0];
        $cwsnBenchmarkedResults = array_sum($cwsnOverallCounts);
        $schoolComparison = [
            'health' => $this->comparisonRate($schoolBmiCounts['N'], $schoolBmiCounts['total']),
            'fitness' => $this->comparisonRate((int) $schoolFitnessMetrics['positive'], (int) $schoolFitnessMetrics['total']),
            'cwsn' => $this->comparisonRate($cwsnOverallCounts['HFZ'], $cwsnBenchmarkedResults),
        ];

        $stateDistributions = [];

        foreach ($stateHealthLevels as $state => $stateCounts) {
            $stateDistributions[] = [
                'name' => (string) $state,
                'healthy_percentage' => $this->percentage((int) $stateCounts['healthy'], (int) $stateCounts['total']),
                'sample_size' => (int) $stateCounts['total'],
            ];
        }
        usort($stateDistributions, fn (array $first, array $second): int => $second['healthy_percentage'] <=> $first['healthy_percentage']);
        $nationalHealthTotal = $nationalHealthCounts['total'];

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
            'leaderboard' => array_values($leaderboardById),
            'activity' => [
                'sessions' => (int) $activitySummary->sessions,
                'trainers' => (int) $activitySummary->trainers,
                'unique_activities' => (int) $activitySummary->unique_activities,
                'present' => (int) $activitySummary->present,
                'absent' => (int) $activitySummary->absent,
                'trainers_list' => $trainerRows->map(fn (object $trainer): array => [
                    'name' => (string) $trainer->name,
                    'sessions' => (int) $trainer->sessions,
                    'days_active' => (int) $trainer->days_active,
                ])->all(),
                'latest' => $latestActivities->map(fn (object $activity): array => [
                    'date' => (string) $activity->date,
                    'activity' => (string) ($activity->activity ?? 'Activity'),
                    'trainer' => (string) ($activity->trainer ?? '—'),
                    'class_name' => (string) ($activity->class_name ?? '—'),
                    'section' => (string) ($activity->section ?? '—'),
                    'period' => (string) ($activity->period ?? '—'),
                ])->all(),
                'classes' => $activityClasses,
            ],
            'school_comparison' => $schoolComparison,
            'geography' => [
                'healthy_percentage' => $this->percentage($nationalHealthCounts['healthy'], $nationalHealthTotal),
                'needs_improvement_percentage' => $this->percentage($nationalHealthCounts['needs_improvement'], $nationalHealthTotal),
                'health_risk_percentage' => $this->percentage($nationalHealthCounts['risk'], $nationalHealthTotal),
                'sample_size' => $nationalHealthTotal,
                'states' => $stateDistributions,
            ],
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
            'Health risk' => ['OB', 'Health Risk'],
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
                    ($fitnessLevels['L5'] ?? 0) + ($fitnessLevels['L6'] ?? 0) + ($fitnessLevels['L7'] ?? 0),
                    $fitnessTotal
                )
                : null,
            'health_level' => $healthLevelCounts === [] ? '—' : (string) array_key_first($healthLevelCounts),
            'fitness_level' => $fitnessLevelCounts === [] ? '—' : (string) array_key_first($fitnessLevelCounts),
        ];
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
     * @return array{percentage: ?float, sample_size: int}
     */
    private function comparisonRate(int $positive, int $total): array
    {
        return [
            'percentage' => $total > 0 ? $this->percentage($positive, $total) : null,
            'sample_size' => $total,
        ];
    }

    private function percentage(int $part, int $total): float
    {
        return $total > 0 ? round(($part / $total) * 100, 1) : 0.0;
    }
}
