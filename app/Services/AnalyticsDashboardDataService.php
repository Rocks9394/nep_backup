<?php

namespace App\Services;

use App\Traits\ReportHelperTrait;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AnalyticsDashboardDataService
{
    use ReportHelperTrait;

    public function __construct(private NationalHealthDistributionApi $nationalHealthDistributionApi) {}

    /**
     * @param  Collection<int, object>  $terms
     * @return array{
     *     students: array{total: int, normal: int, cwsn: int, boys: int, girls: int},
     *     assessment: array{registered: int, completed: int, ongoing: int, yet_to_start: int, completion_percentage: float, ongoing_percentage: float, yet_to_start_percentage: float, uncategorised: int, groups: array{normal: array{registered: int, completed: int, ongoing: int, yet_to_start: int, completed_percentage: float, ongoing_percentage: float, yet_to_start_percentage: float}, cwsn: array{registered: int, completed: int, ongoing: int, yet_to_start: int, completed_percentage: float, ongoing_percentage: float, yet_to_start_percentage: float}}},
     *     health: array{previous_term: ?string, current_term: ?string, categories: array<int, array{label: string, previous: float, current: float, previous_count: int, current_count: int}>, groups: array<string, array<int, array{label: string, previous: float, current: float, previous_count: int, current_count: int}>>, national_percentages: array<int, float>, national_sample_size: int},
     *     fitness: array{target_percentage: float, categories: array<int, array{key: string, name: string, levels: array<string, float>, target_percentage: float, sample_size: int}>, tests: array<string, array<int, array{name: string, percentage: float, sample_size: int, terms: array<int, array{label: string, percentage: float, sample_size: int}>}>>},
     *     fitness_levels: array{previous_term: ?string, current_term: ?string, skills: array<int, string>, counts: array{previous: array<string, array<string, int>>, current: array<string, array<string, int>>}},
     *     cwsn: array{assessed_students: int, enrolled_students: int, test_results: int, outcomes: array<string, float>, categories: array<int, array{key: string, name: string, outcomes: array<string, float>, sample_size: int}>, tests: array<string, array<int, array{name: string, percentage: float, sample_size: int, terms: array<int, array{label: string, percentage: float, sample_size: int}>}>>},
     *     class_performance: array<int, array{name: string, groups: array<string, array{health: ?float, fitness: ?float, health_level: string, fitness_level: string}>}>,
     *     leaderboard: array<int, array{id: int, name: string, class_name: string, group: string, health: ?float, fitness: ?float, health_level: string, fitness_level: string}>,
     *     activity: array{sessions: int, trainers: int, unique_activities: int, present: int, absent: int, trainers_list: array<int, array{name: string, sessions: int, days_active: int}>, latest: array<int, array{date: string, activity: string, trainer: string, class_name: string, section: string, period: string}>, classes: array<int, array{name: string, section: string, students: int, boys: int, girls: int, sessions: int, present: int}>},
     *     rankings: array<string, array<string, array{rank: ?int, total_schools: int, percentage: ?float}>>,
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
                ->whereIn('r.level', ['L1', 'L2', 'L3', 'L4', 'L5', 'L6', 'L7'])
                ->selectRaw('
                    category.TestCategoryID as category_id,
                    category.TestCategoryName as category_name,
                    sr.id as test_id,
                    sr.skill_name as test_name,
                    r.TermId as term_id,
                    r.level,
                    COUNT(*) as result_count
                ')
                ->groupBy('category.TestCategoryID', 'category.TestCategoryName', 'sr.id', 'sr.skill_name', 'r.TermId', 'r.level')
                ->orderBy('category.TestCategoryID')
                ->orderBy('sr.id')
                ->get();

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
            $levelCounts = $fitnessLevels[$categoryId] ?? [];
            $categoryTotal = array_sum($levelCounts);
            $categoryTargetCount = array_sum(array_intersect_key($levelCounts, array_flip(['L5', 'L6', 'L7'])));
            $fitnessTargetCount += $categoryTargetCount;
            $fitnessResultCount += $categoryTotal;
            $levelPercentages = [];

            foreach (['L1', 'L2', 'L3', 'L4', 'L5', 'L6', 'L7'] as $level) {
                $levelPercentages[$level] = $this->percentage($levelCounts[$level] ?? 0, $categoryTotal);
            }

            $categoryKey = 'category-'.$categoryId;
            $fitnessCategories[] = [
                'key' => $categoryKey,
                'name' => $categoryName,
                'levels' => $levelPercentages,
                'target_percentage' => $this->percentage($categoryTargetCount, $categoryTotal),
                'sample_size' => $categoryTotal,
            ];
            $interactiveTests[$categoryKey] = [];

            foreach ($fitnessTests[$categoryId] ?? [] as $test) {
                $testTerms = [];
                $testTotal = 0;
                $testTargetCount = 0;

                foreach ($terms as $term) {
                    $termId = (int) $term->id;
                    $termCounts = $test['terms'][$termId] ?? [];
                    $termTotal = array_sum($termCounts);
                    $termTargetCount = array_sum(array_intersect_key($termCounts, array_flip(['L5', 'L6', 'L7'])));
                    $testTotal += $termTotal;
                    $testTargetCount += $termTargetCount;
                    $testTerms[] = [
                        'label' => $termLabels[$termId] ?? 'Term',
                        'percentage' => $this->percentage($termTargetCount, $termTotal),
                        'sample_size' => $termTotal,
                    ];
                }

                $interactiveTests[$categoryKey][] = [
                    'name' => $test['name'],
                    'percentage' => $this->percentage($testTargetCount, $testTotal),
                    'sample_size' => $testTotal,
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
                $score = $row->{$cwsnColumns[$testId]};

                if (! is_numeric($score) || ($testId === 32 && in_array((float) $score, [1000.0, 1001.0, 1002.0], true))) {
                    continue;
                }

                $cwsnResultCount++;
                $cwsnStudentIds[(int) $row->joined_student_id] = true;

                if ($age === null || $gender === null) {
                    continue;
                }

                $benchmark = $cwsnBenchmarks->get((int) $test->test_type_id)?->get($age.'|'.$gender);

                if (! $benchmark) {
                    continue;
                }

                $outcome = $this->classifyCwsnFitnessOutcome((float) $score, $benchmark);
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

            if ($categoryTotal === 0) {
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
                'sample_size' => $categoryTotal,
            ];
            $interactiveCwsnTests[$categoryKey] = [];

            foreach ($counts['tests'] ?? [] as $test) {
                $testTerms = [];
                $testTotal = 0;
                $testHfzCount = 0;

                foreach ($terms as $term) {
                    $termId = (int) $term->id;
                    $outcomes = $test['terms'][$termId] ?? [];
                    $termTotal = array_sum($outcomes);
                    $testTotal += $termTotal;
                    $testHfzCount += $outcomes['HFZ'] ?? 0;
                    $testTerms[] = [
                        'label' => $termLabels[$termId] ?? 'Term',
                        'percentage' => $this->percentage($outcomes['HFZ'] ?? 0, $termTotal),
                        'sample_size' => $termTotal,
                    ];
                }

                $interactiveCwsnTests[$categoryKey][] = [
                    'name' => $test['name'],
                    'percentage' => $this->percentage($testHfzCount, $testTotal),
                    'sample_size' => $testTotal,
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

            $schoolComparisonMetrics[$schoolIdValue]['region'] = $row->region;
            $schoolComparisonMetrics[$schoolIdValue]['zone'] = $row->zonename;
            $schoolComparisonMetrics[$schoolIdValue]['state'] = $row->state;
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

        $currentSchoolMetrics = $schoolComparisonMetrics[$schoolId] ?? [];
        $rankings = [];

        foreach (['health', 'fitness'] as $indicator) {
            $currentTotal = (int) ($currentSchoolMetrics[$indicator]['total'] ?? 0);
            $currentPercentage = $currentTotal > 0
                ? $this->percentage((int) $currentSchoolMetrics[$indicator]['positive'], $currentTotal)
                : null;
            $rankings[$indicator] = [];

            foreach ([
                'national' => fn (array $metrics): bool => true,
                'regional' => fn (array $metrics): bool => filled($currentSchoolMetrics['region'] ?? null)
                    && (string) ($metrics['region'] ?? '') === (string) $currentSchoolMetrics['region'],
                'zonal' => fn (array $metrics): bool => filled($currentSchoolMetrics['zone'] ?? null)
                    && (string) ($metrics['zone'] ?? '') === (string) $currentSchoolMetrics['zone'],
            ] as $scope => $matchesScope) {
                $peerPercentages = [];

                foreach ($schoolComparisonMetrics as $peerSchoolId => $metrics) {
                    $peerTotal = (int) ($metrics[$indicator]['total'] ?? 0);

                    if ($peerTotal === 0 || ! $matchesScope($metrics)) {
                        continue;
                    }

                    $peerPercentages[$peerSchoolId] = $this->percentage(
                        (int) $metrics[$indicator]['positive'],
                        $peerTotal
                    );
                }

                $rank = null;
                $totalSchools = count($peerPercentages);

                if ($currentPercentage !== null && isset($peerPercentages[$schoolId])) {
                    $rank = 1;

                    foreach ($peerPercentages as $peerPercentage) {
                        if ($peerPercentage > $currentPercentage) {
                            $rank++;
                        }
                    }
                }

                $rankings[$indicator][$scope] = [
                    'rank' => $rank,
                    'total_schools' => $totalSchools,
                    'percentage' => $currentPercentage,
                ];
            }
        }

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
            'rankings' => $rankings,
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

    private function percentage(int $part, int $total): float
    {
        return $total > 0 ? round(($part / $total) * 100, 1) : 0.0;
    }
}
