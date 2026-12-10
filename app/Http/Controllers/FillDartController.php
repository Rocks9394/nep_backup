<?php

namespace App\Http\Controllers;

use App\Helpers\Helper;
use App\Imports\TermExamImportData;
use App\Models\Activity;
use App\Models\Media;
use App\Models\Report;
use App\Models\School;
use App\Models\Sclass;
use App\Models\Sport;
use App\Models\Technique;
use App\Models\TermMaster;
use App\Models\TrainerActivity;
use App\Models\TrainerOtherDuty;
use App\Models\User;
use App\Models\ViewDart;
use App\Traits\ReportHelperTrait;
use Auth;
use Carbon\Carbon;
use DB;
use Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Redirect;
use Response;
use Session;
use Validator;

class FillDartController extends Controller
{
    use ReportHelperTrait;

    public function __construct()
    {
        // $this->middleware('auth');
        $this->middleware(['auth', 'trainerschool'])->except('ParisOlympics', 'viewSchoolDart');
    }

    public function dashboard(Request $request){
        $user = auth()->user();
        $userId = $user->id;
        $roleId = $user->role_id;
        $title = 'Dashboard';

        $year = date('Y');
        $month = date('m');
        $academicYear = ($month >= 4)
            ? $year.'-'.($year + 1)
            : ($year - 1).'-'.$year;


        // Fetch schools assigned to trainer
        $SchoolTrainers = DB::table('school_trainers')
            ->join('schools', 'schools.id', '=', 'school_trainers.school_id')
            ->select('schools.id', 'schools.school_name', 'schools.logo')
            ->where('school_trainers.trainer_id', $userId)
            ->where('school_trainers.status', 1)
            ->get();

        $hasSchools = $SchoolTrainers->isNotEmpty();

        $SchoolName = 'Select School';
        $dashboardModules = collect();
        $schoolDetails = null;
        $schoolId = null;

        $categories = [];
        $levelNames = [];
        $levelColors = [];
        $chartSeries = [];
        $matrix = [];

        $terms = collect();
        $selectedTerm = null;

        $normalStudents = 0;
        $cwsnStudents = 0;
        $hasNormalStudents = false;
        $hasCwsnStudents = false;

        $totalStudents = 0;
        $totalCompleted = 0;
        $totalOngoing = 0;
        $totalYetToStart = 0;

        $healthData = ['labels' => []];
        $healthBreakdown = [];

        $cwsnFitnessTests = collect();

        $cwsnSkillAnalysis = [
            'labels' => [],
            'datasets' => [],
        ];

        // Role-based dashboard logic
        switch ($roleId) {

            case 4: // School role

                $schoolId = DB::table('school_reference')
                    ->where('school_user_id', $userId)
                    ->where('status', 1)
                    ->value('school_id');

                break;

            case 3: // Trainer role

                // Automatically select if trainer has only one school
                if ($SchoolTrainers->count() == 1) {

                    $schoolId = $SchoolTrainers->first()->id;
                    Session::put('SelectSchoolId', $schoolId);

                } elseif ($SchoolTrainers->count() > 1) {

                    // Get selected school from request
                    if ($request->filled('select_school_id')) {

                        $encryptedSchoolId = ($request->input('select_school_id'));

                        $selectedSchoolId = Crypt::decryptString($encryptedSchoolId);
                        // Validate school assignment
                        $isAssigned = $SchoolTrainers->contains(function ($school) use ($selectedSchoolId) {
                            return (int) $school->id === (int) $selectedSchoolId;
                        });

                        if ($isAssigned) {
                            Session::put('SelectSchoolId', $selectedSchoolId);
                        }
                    }

                    $schoolId = Session::get('SelectSchoolId');

                    // Validate session school
                    if ($schoolId && !$SchoolTrainers->contains(function ($school) use ($schoolId) {
                        return (int) $school->id === (int) $schoolId;
                    })) {
                        Session::forget('SelectSchoolId');
                        $schoolId = null;
                    }

                    // Do not load dashboard data until school selection
                    if (!$schoolId) {
                        return view('fill-darts.dashboard-new', compact(
                            'title',
                            'SchoolTrainers',
                            'SchoolName',
                            'hasSchools',
                            'schoolId',
                            'user',
                            'dashboardModules',
                            'academicYear',
                            'categories',
                            'levelNames',
                            'levelColors',
                            'chartSeries',
                            'matrix',
                            'terms',
                            'selectedTerm',
                            'normalStudents',
                            'cwsnStudents',
                            'hasNormalStudents',
                            'hasCwsnStudents',
                            'totalStudents',
                            'totalCompleted',
                            'totalOngoing',
                            'totalYetToStart',
                            'healthData',
                            'healthBreakdown',
                            'cwsnFitnessTests',
                            'cwsnSkillAnalysis'
                        ));
                    }
                } else {

                    // Trainer has no assigned schools
                    Session::forget('SelectSchoolId');

                    return view('fill-darts.dashboard-new', compact(
                        'title',
                        'SchoolTrainers',
                        'SchoolName',
                        'hasSchools',
                        'schoolId',
                        'user',
                        'dashboardModules',
                        'academicYear',
                        'categories',
                        'levelNames',
                        'levelColors',
                        'chartSeries',
                        'matrix',
                        'terms',
                        'selectedTerm',
                        'normalStudents',
                        'cwsnStudents',
                        'hasNormalStudents',
                        'hasCwsnStudents',
                        'totalStudents',
                        'totalCompleted',
                        'totalOngoing',
                        'totalYetToStart',
                        'healthData',
                        'healthBreakdown',
                        'cwsnFitnessTests',
                        'cwsnSkillAnalysis'
                    ));
                }

                break;

            case 8: // Delegate role

                $schoolRef = DB::table('school_reference')
                    ->where('school_user_id', $userId)
                    ->first();

                if ($schoolRef) {

                    $schoolId = $schoolRef->school_id;

                    $schoolDetails = DB::table('schools')
                        ->select('school_name', 'logo', 'school_code')
                        ->where('id', $schoolId)
                        ->first();

                    if ($schoolRef->status == 1) {

                        $allowedModules = json_decode(
                            $user->usermeta->module_access ?? '[]',
                            true
                        );

                        $dashboardModules = DB::table('dashboard_modules')
                            ->whereIn('route_name', $allowedModules)
                            ->whereIn('role_id', [0, 4])
                            ->where('status', 1)
                            ->orderBy('order_no', 'asc')
                            ->get();
                    }
                }

                break;
        }

        if ($schoolId) {
            $SchoolName = DB::table('schools')
                ->select('school_name', 'logo')
                ->where('id', $schoolId)
                ->first();
        }

        if ($request->term_id) {
            [$academic_year, $term_id] = explode('|', $request->term_id);
            $academicYear = $academic_year;
        }

        $baseQuery = DB::table('schools_assessment as s')
            ->where('s.school_id', $schoolId)->where('academic_year', $academicYear);

        $regTrainers = DB::table('users')->where('role_id', 3)->count('id');

        $totals = (clone $baseQuery)
            ->selectRaw('
                COALESCE(SUM(s.registered_students),0) as total_students,
                COALESCE(SUM(s.completed),0) as total_completed,
                COALESCE(SUM(s.ongoing),0) as total_ongoing,
                COALESCE(SUM(s.yet_to_start),0) as total_yet_to_start
            ')
            ->first();

        $studentCategoryCounts = DB::table('students')
            ->where('school_id', $schoolId)
            ->whereIn('status', ['active', 'promoted'])
            ->where('academic_year', $academicYear)
            ->selectRaw("
				COUNT(CASE WHEN is_pwd = '0' THEN 1 END) as normal_students,
				COUNT(CASE WHEN is_pwd = '1' THEN 1 END) as cwsn_students
			")
            ->first();

        $normalStudents = $studentCategoryCounts->normal_students;
        $cwsnStudents = $studentCategoryCounts->cwsn_students;
        $hasNormalStudents = (int) $normalStudents > 0;
        $hasCwsnStudents = (int) $cwsnStudents > 0;

        $currentTermId = $this->getTermId($schoolId);
        $termIds = $this->getCurrentAndPreviousTermIds($schoolId, (int) $currentTermId);
        $terms = TermMaster::whereIn('id', $termIds)->get();

        if ($request->has('term_id')) {
            [$academic_year, $selectedTerm] = explode('|', $request->term_id);
            $isValidTerm = TermMaster::where('id', $selectedTerm)
                ->where('school_id', $schoolId)
                ->exists();

            if ($isValidTerm) {
                $termIds = $this->getCurrentAndPreviousTermIds($schoolId, (int) $selectedTerm);
            } else {
                $selectedTerm = $currentTermId;
            }
        } else {
            $selectedTerm = $currentTermId;
        }

        // echo"<pre>";print_r($termIds);exit();

        $bmiData = DB::table('SeniorTestResults')
            ->join('students', 'students.id', '=', 'SeniorTestResults.StudentID')
            ->select(
                'SeniorTestResults.LEVEL',
                'students.is_pwd',
                DB::raw('COUNT(SeniorTestResults.StudentID) AS Total_Student'),
                'SeniorTestResults.TermId'
            )
            ->whereIn('SeniorTestResults.TermId', $termIds)
            ->where('SeniorTestResults.SchoolID', $schoolId)
            ->whereIn('SeniorTestResults.TestTypeID', [18, 33])
            ->groupBy('SeniorTestResults.LEVEL', 'students.is_pwd', 'SeniorTestResults.TermId')
            // ->orderByRaw("FIELD(LEVEL, 'UW', 'N', 'OW', 'OB')")
            ->get();

        // echo"<pre>";print_r($bmiData);exit();
        $levelMapping = [
            'Very Lean' => 'UW',
            'Healthy Fitness Zone' => 'N',
            'Needs Improvement' => 'OW',
            'Health Risk' => 'OB',
        ];

        $levels = ['UW', 'N', 'OW', 'OB'];
        $mapped = $bmiData->keyBy(function ($item) {
            return $item->LEVEL.'_'.$item->TermId;
        });

        $healthData = [
            'labels' => $levels,
        ];
        $healthBreakdown = [];

        foreach ($termIds as $termId) {
            $counts = array_fill_keys($levels, 0);
            $termKey = "term_$termId";
            $healthBreakdown[$termKey] = [];
            foreach ($levels as $level) {
                $healthBreakdown[$termKey][$level] = [
                    'normal' => 0,
                    'cwsn' => 0,
                    'other' => 0,
                ];
            }

            foreach ($bmiData->where('TermId', $termId) as $item) {

                $level = $item->LEVEL;
                $count = (int) $item->Total_Student;

                if (isset($levelMapping[$level])) {
                    $level = $levelMapping[$level];
                }

                if (isset($counts[$level])) {
                    $counts[$level] += $count;
                    $group = match ((string) $item->is_pwd) {
                        '0' => 'normal',
                        '1' => 'cwsn',
                        default => 'other',
                    };
                    $healthBreakdown[$termKey][$level][$group] += $count;
                }
            }

            $healthData[$termKey] = array_values($counts);
        }

        // echo"<pre>";print_r($termIds);exit();

        $data = DB::table('SeniorTestResults as str')
            ->join('skill_reports as sr', 'sr.id', '=', 'str.TestTypeID')
            ->join('students', 'students.id', '=', 'str.StudentID')
            ->where('students.is_pwd', '0')
            ->select(
                'sr.skill_name',
                'str.level',
                'str.TermId',
                DB::raw('COUNT(StudentID) as total')
            )
            ->where('str.SchoolID', $schoolId)
            ->whereIn('str.TermId', $termIds)
            ->whereIn('str.TestTypeID', [16, 17, 19, 20, 21, 22, 23])
            ->whereNotNull('str.level')
            ->whereNotIn('str.level', ['', 'N.A.'])
            ->whereRaw("str.level REGEXP '^L[1-7]$'")
            ->groupBy('sr.skill_name', 'str.level', 'str.TermId')
            ->orderBy('sr.skill_name')
            ->orderByRaw('CAST(SUBSTRING(str.level, 2) AS UNSIGNED)')
            ->get();

        $skills = [];
        $termsList = [];
        $matrix = [];

        foreach ($data as $row) {
            $skills[$row->skill_name] = true;
            $termsList[$row->TermId] = true;

            $matrix[$row->TermId][$row->skill_name][$row->level] = (int) $row->total;
        }

        $categories = array_keys($skills);
        $levelNames = ['L1', 'L2', 'L3', 'L4', 'L5', 'L6', 'L7'];

        $levelColors = [
            'L1' => '#fe4a5d', 'L2' => '#ffaa62', 'L3' => '#ffd26e',
            'L4' => '#74c4d6', 'L5' => '#a3d55f', 'L6' => '#6bc04b', 'L7' => '#00953b',
        ];

        // Prepare full chart series for all skills
        $chartSeries = [];

        foreach ($termsList as $termId => $_) {
            foreach ($levelNames as $level) {
                $rowData = [];

                foreach ($categories as $skill) {
                    $rowData[] = $matrix[$termId][$skill][$level] ?? 0;
                }

                $chartSeries[] = [
                    'name' => "Term {$termId} - {$level}",
                    'data' => $rowData,
                    'color' => $levelColors[$level] ?? '#000000',
                ];
            }
        }

        $cwsnFitnessColumns = $this->cwsnFitnessTestColumns();
        if ($hasCwsnStudents) {
            $cwsnFitnessTests = DB::table('skill_reports as sr')
                ->join('TestTypeMaster as ttm', 'ttm.TestTypeID', '=', 'sr.TestTypeMasterID')
                ->join('cwsn_fitness_benchmarks as b', 'b.test_type_id', '=', 'ttm.TestTypeID')
                ->whereIn('sr.id', array_keys($cwsnFitnessColumns))
                ->select('sr.id', 'sr.skill_name')
                ->distinct()
                ->orderBy('sr.skill_name')
                ->get();
            $cwsnSkillAnalysis = $this->getCwsnSkillAnalysis($schoolId, (int) $selectedTerm);
        } else {
            $cwsnFitnessTests = collect();
            $cwsnSkillAnalysis = [
                'labels' => [],
                'datasets' => [],
            ];
        }

        // echo"<pre>";print_r($categories);exit();
        $totalStudents = $totals->total_students;
        $totalCompleted = $totals->total_completed;
        $totalOngoing = $totals->total_ongoing;
        $totalYetToStart = $totals->total_yet_to_start;

        return view('fill-darts.dashboard-new', compact(
            'title',
            'SchoolTrainers',
            'schoolId',
            'SchoolName',
            'hasSchools',
            'user',
            'dashboardModules',
            'totalStudents',
            'normalStudents',
            'cwsnStudents',
            'hasNormalStudents',
            'hasCwsnStudents',
            'totalCompleted',
            'totalOngoing',
            'totalYetToStart',
            'healthData',
            'healthBreakdown',
            'cwsnFitnessTests',
            'cwsnSkillAnalysis',
            'categories',
            'levelNames',
            'levelColors',
            'chartSeries',
            'matrix',
            'academicYear',
            'terms',
            'selectedTerm'
        ));

    }

    /**
     * @return array<int, string>
     */
    private function cwsnFitnessTestColumns(): array
    {
        return [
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
    }

    /**
     * @return array{
     *     labels: array<int, string>,
     *     recordCounts: array<int, int>,
     *     datasets: array<string, array{counts: array<int, int>, percentages: array<int, float|int>}>
     * }
     */
    private function getCwsnSkillAnalysis(int $schoolId, int $termId): array
    {
        $testColumns = $this->cwsnFitnessTestColumns();
        $testTypes = DB::table('skill_reports as sr')
            ->join('TestTypeMaster as ttm', 'ttm.TestTypeID', '=', 'sr.TestTypeMasterID')
            ->whereIn('sr.id', array_keys($testColumns))
            ->select('sr.id', 'sr.skill_name', 'ttm.TestTypeID as test_type_id')
            ->orderBy('sr.skill_name')
            ->get();

        $benchmarksByType = DB::table('cwsn_fitness_benchmarks')
            ->whereIn('test_type_id', $testTypes->pluck('test_type_id')->unique())
            ->get()
            ->groupBy('test_type_id')
            ->map(fn (Collection $benchmarks) => $benchmarks->keyBy(
                fn (object $benchmark) => $benchmark->age.'|'.strtolower($benchmark->gender)
            ));

        $availableTestColumns = [];
        $testNames = [];
        $benchmarksByTest = [];

        foreach ($testTypes as $testType) {
            $testId = (int) $testType->id;
            $benchmarks = $benchmarksByType->get($testType->test_type_id);

            if (! $benchmarks || ! isset($testColumns[$testId])) {
                continue;
            }

            $availableTestColumns[$testId] = $testColumns[$testId];
            $testNames[$testId] = $testType->skill_name;
            $benchmarksByTest[$testId] = $benchmarks;
        }

        if ($availableTestColumns === []) {
            return [
                'labels' => [],
                'recordCounts' => [],
                'datasets' => [],
            ];
        }

        $query = DB::table('CwsnTestResultSummary as r')
            ->join('students as s', 's.id', '=', 'r.student_id')
            ->where('r.term_id', $termId)
            ->where('s.school_id', $schoolId)
            ->where('s.is_pwd', '1')
            ->whereIn('s.class_id', [5, 6, 7, 8, 9, 10, 11, 12])
            ->whereNotIn('s.status', ['transfer', 'deactivated'])
            ->select('s.dob', 's.gender');

        foreach ($availableTestColumns as $testId => $scoreColumn) {
            $query->addSelect("r.$scoreColumn as cwsn_test_$testId");
        }

        $query->where(function ($scoreQuery) use ($availableTestColumns): void {
            foreach ($availableTestColumns as $scoreColumn) {
                $scoreQuery->orWhereNotNull("r.$scoreColumn");
            }
        });

        return $this->summarizeCwsnSkillAnalysisRows(
            $query->get(),
            $availableTestColumns,
            $testNames,
            $benchmarksByTest
        );
    }

    /**
     * @param  array<int, string>  $testColumns
     * @param  array<int, string>  $testNames
     * @param  array<int, Collection>  $benchmarksByTest
     * @return array{
     *     labels: array<int, string>,
     *     recordCounts: array<int, int>,
     *     datasets: array<string, array{counts: array<int, int>, percentages: array<int, float|int>}>
     * }
     */
    private function summarizeCwsnSkillAnalysisRows(
        Collection $rows,
        array $testColumns,
        array $testNames,
        array $benchmarksByTest
    ): array {
        $outcomes = ['NI', 'AFZ', 'HFZ'];
        $countsByTest = array_fill_keys(
            array_keys($testColumns),
            array_fill_keys($outcomes, 0)
        );
        $recordCountsByTest = array_fill_keys(array_keys($testColumns), 0);

        foreach ($rows as $row) {
            $gender = match (strtolower(trim((string) $row->gender))) {
                'male' => 'boys',
                'female' => 'girls',
                default => null,
            };
            $age = $row->dob ? Carbon::parse($row->dob)->age : null;

            foreach ($testColumns as $testId => $scoreColumn) {
                $score = $row->{"cwsn_test_$testId"};
                if (! is_numeric($score)) {
                    continue;
                }

                $score = (float) $score;
                if ($testId === 32 && in_array($score, [1000.0, 1001.0, 1002.0], true)) {
                    continue;
                }

                $recordCountsByTest[$testId]++;

                if ($age === null || $gender === null) {
                    continue;
                }

                $benchmark = $benchmarksByTest[$testId]->get($age.'|'.$gender);
                if (! $benchmark) {
                    continue;
                }

                $outcome = $this->classifyCwsnFitnessOutcome($score, $benchmark);
                $countsByTest[$testId][$outcome]++;
            }
        }

        $testIds = array_keys($testColumns);
        $datasets = [];

        foreach ($outcomes as $outcome) {
            $counts = [];
            $percentages = [];

            foreach ($testIds as $testId) {
                $testCounts = $countsByTest[$testId];
                $total = array_sum($testCounts);
                $count = $testCounts[$outcome];
                $counts[] = $count;
                $percentages[] = $total > 0
                    ? round(($count / $total) * 100, 1)
                    : 0;
            }

            $datasets[$outcome] = [
                'counts' => $counts,
                'percentages' => $percentages,
            ];
        }

        return [
            'labels' => array_values(array_map(
                fn (int $testId): string => $testNames[$testId],
                $testIds
            )),
            'recordCounts' => array_values(array_map(
                fn (int $testId): int => $recordCountsByTest[$testId],
                $testIds
            )),
            'datasets' => $datasets,
        ];
    }

    private function dashboardSchoolId(): ?int
    {
        $user = auth()->user();
        if ((int) $user->role_id === 3) {
            $selectedSchoolId = Session::get('SelectSchoolId');
            $query = DB::table('school_trainers')
                ->where('trainer_id', $user->id)
                ->where('status', 1);

            if ($selectedSchoolId) {
                $query->where('school_id', $selectedSchoolId);
            }

            $schoolId = $query->value('school_id');
        } else {
            $schoolId = DB::table('school_reference')
                ->where('school_user_id', $user->id)
                ->where('status', 1)
                ->value('school_id');
        }

        return $schoolId ? (int) $schoolId : null;
    }

    private function getCwsnFitnessRows(
        string $scoreColumn,
        ?int $schoolId,
        array $termIds,
        ?string $academicYear
    ): Collection {
        $query = DB::table('CwsnTestResultSummary as r')
            ->join('students as s', 's.id', '=', 'r.student_id')
            ->join('term_masters as tm', 'tm.id', '=', 'r.term_id')
            ->where('s.is_pwd', '1')
            ->whereIn('s.class_id', [5, 6, 7, 8, 9, 10, 11, 12])
            ->whereNotIn('s.status', ['transfer', 'deactivated'])
            ->whereNotNull("r.$scoreColumn")
            ->select('r.term_id', 's.dob', 's.gender', "r.$scoreColumn as score");

        if ($schoolId !== null) {
            $query->where('s.school_id', $schoolId);
        }

        if ($termIds !== []) {
            $query->whereIn('r.term_id', $termIds);
        }

        if ($academicYear !== null) {
            $query->where('tm.academic_year', $academicYear);
        }

        return $query->get();
    }

    /**
     * @return array{
     *     total_results: int,
     *     categories: array{
     *         NI: array{count: int, percentage: int|float},
     *         AFZ: array{count: int, percentage: int|float},
     *         HFZ: array{count: int, percentage: int|float}
     *     }
     * }
     */
    private function summarizeCwsnFitnessRows(
        Collection $rows,
        Collection $benchmarks,
        int $testId
    ): array {
        $categories = array_fill_keys(['NI', 'AFZ', 'HFZ'], 0);
        $totalResults = 0;

        foreach ($rows as $row) {
            if (! $row->dob || ! is_numeric($row->score)) {
                continue;
            }

            $score = (float) $row->score;
            if ($testId === 32 && in_array($score, [1000.0, 1001.0, 1002.0], true)) {
                continue;
            }

            $gender = match (strtolower(trim((string) $row->gender))) {
                'male' => 'boys',
                'female' => 'girls',
                default => null,
            };
            if ($gender === null) {
                continue;
            }

            $age = Carbon::parse($row->dob)->age;
            $benchmark = $benchmarks->get($age.'|'.$gender);
            if (! $benchmark) {
                continue;
            }

            $outcome = $this->classifyCwsnFitnessOutcome($score, $benchmark);
            $categories[$outcome]++;
            $totalResults++;
        }

        $distribution = [];
        foreach ($categories as $category => $count) {
            $distribution[$category] = [
                'count' => $count,
                'percentage' => $totalResults
                    ? round(($count / $totalResults) * 100, 1)
                    : 0,
            ];
        }

        return [
            'total_results' => $totalResults,
            'categories' => $distribution,
        ];
    }

    private function summarizeCwsnFitnessAcrossTests(
        ?string $academicYear,
        array $testColumns,
        ?int $schoolId = null,
        ?array $termIds = null
    ): array {
        $testTypes = DB::table('skill_reports as sr')
            ->join('TestTypeMaster as ttm', 'ttm.TestTypeID', '=', 'sr.TestTypeMasterID')
            ->whereIn('sr.id', array_keys($testColumns))
            ->select('sr.id', 'ttm.TestTypeID as test_type_id')
            ->get();

        $benchmarksByType = DB::table('cwsn_fitness_benchmarks')
            ->whereIn('test_type_id', $testTypes->pluck('test_type_id')->unique())
            ->get()
            ->groupBy('test_type_id')
            ->map(fn (Collection $benchmarks) => $benchmarks->keyBy(
                fn (object $benchmark) => $benchmark->age.'|'.strtolower($benchmark->gender)
            ));

        $availableTestColumns = [];
        $benchmarksByTest = [];
        foreach ($testTypes as $testType) {
            $testId = (int) $testType->id;
            $benchmarks = $benchmarksByType->get($testType->test_type_id);
            if (! $benchmarks || ! isset($testColumns[$testId])) {
                continue;
            }

            $availableTestColumns[$testId] = $testColumns[$testId];
            $benchmarksByTest[$testId] = $benchmarks;
        }

        abort_if($availableTestColumns === [], 422, 'No benchmark-supported CWSN fitness tests are configured.');

        $query = DB::table('CwsnTestResultSummary as r')
            ->join('students as s', 's.id', '=', 'r.student_id')
            ->join('term_masters as tm', 'tm.id', '=', 'r.term_id')
            ->where('s.is_pwd', '1')
            ->whereIn('s.class_id', [5, 6, 7, 8, 9, 10, 11, 12])
            ->whereNotIn('s.status', ['transfer', 'deactivated'])
            ->select('s.dob', 's.gender');

        if ($academicYear !== null) {
            $query->where('tm.academic_year', $academicYear);
        }

        if ($schoolId !== null) {
            $query->where('s.school_id', $schoolId);
        }

        if ($termIds !== null) {
            $query->whereIn('r.term_id', $termIds);
        }

        foreach ($availableTestColumns as $testId => $scoreColumn) {
            $query->addSelect("r.$scoreColumn as cwsn_test_$testId");
        }

        $query->where(function ($scoreQuery) use ($availableTestColumns) {
            foreach ($availableTestColumns as $scoreColumn) {
                $scoreQuery->orWhereNotNull("r.$scoreColumn");
            }
        });

        $categories = array_fill_keys(['NI', 'AFZ', 'HFZ'], 0);
        $totalResults = 0;
        foreach ($query->get() as $row) {
            if (! $row->dob) {
                continue;
            }

            $gender = match (strtolower(trim((string) $row->gender))) {
                'male' => 'boys',
                'female' => 'girls',
                default => null,
            };
            if ($gender === null) {
                continue;
            }

            $age = Carbon::parse($row->dob)->age;
            foreach ($availableTestColumns as $testId => $scoreColumn) {
                $score = $row->{"cwsn_test_$testId"};
                if (! is_numeric($score)) {
                    continue;
                }

                $score = (float) $score;
                if ($testId === 32 && in_array($score, [1000.0, 1001.0, 1002.0], true)) {
                    continue;
                }

                $benchmark = $benchmarksByTest[$testId]->get($age.'|'.$gender);
                if (! $benchmark) {
                    continue;
                }

                $outcome = $this->classifyCwsnFitnessOutcome($score, $benchmark);
                $categories[$outcome]++;
                $totalResults++;
            }
        }

        $distribution = [];
        foreach ($categories as $category => $count) {
            $distribution[$category] = [
                'count' => $count,
                'percentage' => $totalResults
                    ? round(($count / $totalResults) * 100, 1)
                    : 0,
            ];
        }

        return [
            'total_results' => $totalResults,
            'categories' => $distribution,
        ];
    }

    public function index(Request $request)
    {

        try {

            $userId = Auth::id();
            $role_id = Auth::user()->role_id;

            if ($role_id != 3) {
                exit('--you are not a teacher. teacher can only access--');
            }

            if (! empty(Session::get('SelectSchoolId'))) {
                $SchoolTrainers = DB::table('school_trainers')->where('trainer_id', $userId)->where('school_id', Session::get('SelectSchoolId'))->where('status', 1)->pluck('school_id');

            } else {

                $SchoolTrainers = DB::table('school_trainers')->where('trainer_id', $userId)->where('status', 1)->pluck('school_id');
            }

            $title = 'Fill DART';

            $sportskills = Sport::orderBY('name', 'ASC')->get();
            $techniques = Technique::orderBY('name', 'ASC')->get();
            $schools = School::WhereIn('id', $SchoolTrainers)->orderBY('school_name', 'ASC')->get();
            $levels = DB::table('levels')->get();

            $schoolId = $SchoolTrainers[0];

            $classes = DB::table('custom_classes')
                ->join('class', 'class.id', '=', 'custom_classes.class_id')
                ->join('students', 'students.custom_class_id', '=', 'custom_classes.id')
                ->select('custom_classes.id', 'custom_classes.class_id', 'custom_classes.section',

                    DB::raw("CASE 
	            WHEN custom_classes.nomenclature IS NOT NULL AND custom_classes.nomenclature <> '' 
	            THEN custom_classes.nomenclature 
	            ELSE class.name 
	          END AS classname")
                )
                ->where('students.status', 'active')
                ->WhereIn('students.school_id', [$schoolId])
                ->groupBy(
                    'custom_classes.id',
                    'custom_classes.class_id',
                    'custom_classes.section',
                    'custom_classes.nomenclature',
                    'class.name',
                    DB::raw("CASE 
				WHEN custom_classes.nomenclature IS NOT NULL AND custom_classes.nomenclature <> '' 
				THEN custom_classes.nomenclature 
				ELSE class.name 
			END")
                )
                ->orderBy('custom_classes.orders', 'ASC')
                ->get();

            $TrainerOtherDuty = TrainerOtherDuty::orderBy('sequence', 'asc')->where('status', 'active')->get();

        } catch (\Exception $e) {
            echo '<pre>';
            print_r($e->getMessage());
            exit('---change the detail');
        }

        if (! empty($schoolId) && $schoolId == 2824) {
            return view('fill-darts.index-ncs', compact('title', 'sportskills', 'techniques', 'schools', 'levels', 'classes', 'schoolId', 'TrainerOtherDuty'));
        } else {
            return view('fill-darts.index', compact('title', 'sportskills', 'techniques', 'schools', 'levels', 'classes', 'schoolId', 'TrainerOtherDuty'));
        }
    }

    /*
    Purpose :- Get the custom class from the school basis.
    Author:- Ajay(Bhawani)
    */

    public function testdata(Request $request)
    {
        $school_id = $request->school_id;

        $classes = DB::table('custom_classes')
            ->join('class', 'class.id', '=', 'custom_classes.class_id')
            ->select('custom_classes.id', 'class_id', 'section', 'class.name AS classname')
            ->where('school_id', $school_id)
            ->orderBy('custom_classes.orders', 'ASC')
            ->get();

        $cls = '<option value="" >--select--</option>';
        if (! empty($cls)) {
            foreach ($classes as $clses) {
                $cls .= '<option value="'.$clses->id.'-'.$clses->class_id.'">'.$clses->classname.'-'.$clses->section.'</option>';
            }
        }

        return $cls;

    }

    public function getActivity(Request $request)
    {

        $myArray = explode('-', $request->class_id);
        $cnt = count($myArray);
        if ($cnt > 1) {
            $custm_cls_id = $myArray[0];
            $class_id = $myArray[1];
        } else {
            $class_id = $myArray[0];
        }

        $getactivity = DB::table('activity')
            ->join('activity_technique', 'activity_technique.act_id', '=', 'activity.id')
            ->join('class', 'class.id', '=', 'activity_technique.class_id')
            ->join('skillareas', 'skillareas.id', '=', 'activity_technique.skillarea_id')
            ->join('sports', 'sports.id', '=', 'activity_technique.sportskill_id')
            ->join('techniques', 'techniques.id', '=', 'activity_technique.technique_id')
            ->select('activity.id', 'activity.title')
            ->where('activity_technique.class_id', $class_id)
        // ->where('activity_technique.skillarea_id', $request->skillarea_id)
            ->where('activity_technique.sportskill_id', $request->sports_id)
            ->where('activity_technique.technique_id', $request->technique_id)
            ->where('activity_technique.is_active', '1')
        // ->orderBy('techniques.name', 'ASC')
            ->groupBy('activity.id', 'activity.title')
            ->get();

        $act = '<option value="" >--select--</option>';

        if (! empty($act)) {
            foreach ($getactivity as $acts) {
                $act .= '<option value="'.$acts->id.'">'.$acts->title.'</option>';
            }
        }

        return $act;
    }

    public function getStudents(Request $request)
    {

        // Perform a join between student_map_sports and students to get the necessary data
        /*$students = DB::table('student_map_sports as sms')
        ->join('students as s', 'sms.student_id', '=', 's.id')
        ->where('sms.school_id', 2824)
        ->select('sms.id as map_id', 's.class_id', 's.custom_class_id')
        ->get();

        // Now update all records in a single query
        foreach ($students as $student)
        {
            DB::table('student_map_sports')
            ->where('id', $student->map_id) // Update based on student_map_sports's unique id
            ->update([
            'class_id' => $student->class_id,
            'custom_class_id' => $student->custom_class_id,
            ]);
        }*/

        /*$one = DB::table('student_map_sports')
        ->where('school_id', 2823)
        ->get();

        foreach($one as $kone => $vone )
        {

        $two = DB::table('students')
        ->where('school_id', 2823)
        ->where('id', $vone->student_id)
        ->first();

        DB::table('student_map_sports')
        ->where('school_id', 2823)
        ->update([
        'class_id' => $two->class_id,
        'custom_class_id' => $two->custom_class_id,
        ]);

        }*/

        // echo "<pre>";
        // die('---light weight dddd dgg	---');

        $myArray = explode('-', $request->class_id);
        $school_id = $request->school_id;
        $sports_id = $request->sports_id;
        $skillarea_id = $request->skillarea_id;

        $custm_cls_id = $myArray[0];
        $class_id = $myArray[1];

        if ($skillarea_id == 2) {   		// for specialised sports
            $gtstud = DB::table('student_map_sports')
                ->join('students', 'students.id', '=', 'student_map_sports.student_id')
                ->select('students.id', 'student_name')
                ->where('student_map_sports.school_id', $school_id)
                ->where('student_map_sports.custom_class_id', $custm_cls_id)
                ->where('student_map_sports.class_id', $class_id)
                ->where('student_map_sports.sports_id', $sports_id)
                ->where('students.status', 'active')
                ->get();

        } else {

            $gtstud = DB::table('students')
                ->select('students.id', 'student_name')
                ->where('academic_year', '2026-2027')
                ->where('school_id', $school_id)
                ->where('custom_class_id', $custm_cls_id)
                ->where('class_id', $class_id)
                ->where('status', 'active')
                ->get();

            // echo "<pre>"; print_r($gtstud); exit();

            // echo "<pre>";
            // print_r($gtstud);
            // die('---light weight dgg	---')
        }

        $getActivity = Activity::where('id', $request->activity_id)->first();
        if (! $getActivity) {
            return response()->json(['error' => 'Activity not found'], 404);
        }

        $word = 'wp-content';
        $img = '';
        $mystring = $getActivity->image;
        if (strpos($mystring, $word) !== false) {
            $img = '<img src="'.$getActivity->image.'"  alt="first" width="100" height="100">';
        } elseif (file_exists(public_path('uploads/'.$getActivity->image))) {
            $img = '<img src="'.asset('public/uploads/'.$getActivity->image).'" alt="second" width="100" height="100">';
        } else {
            $img = '<img src="'.asset('public/uploads/images.jpg').'" alt="third" width="100" height="100">';
        }

        return Response::json(['success' => true, 'result' => $gtstud, 'getActivity' => $getActivity, 'activityImg' => $img]);

    }

    public function SubmitFillDart(Request $request)
    {

        $alldata = $request->all();
        $userId = Auth::id();

        $validator = Validator::make($request->all(), [
            'school_id' => 'required|integer|min:1',
            'sclass' => 'required',
            'period' => 'required|integer|min:1',
            'date' => 'required',
            'skillarea' => 'required|integer|min:1',
            'skillsports' => 'required|integer|min:1',
            'technique' => 'required|integer|min:1',
            'std_idd.*' => 'required',
            'activity' => 'required|integer|min:1',

        ]);

        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput();
        }

        $myArray = explode('-', $request->sclass);
        $cnt = count($myArray);
        if ($cnt > 1) {
            $class_id = $myArray[1];
        } else {
            $class_id = $myArray[0];
        }

        $studentids = $request->std_idd;
        $levels = $request->level;

        $sid = $request->school_id;

        $present = $absent = [];
        foreach ($levels as $val) {
            if ($val == 0) {
                $absent[] = $val;
            } else {
                $present[] = $val;
            }
        }

        DB::beginTransaction();

        try {

            foreach ($studentids as $key => $val) {
                Report::where('school_id', $request->school_id)->where('custom_class_id', $request->custm_cls_id)->where('date', $request->date)->where('period', $request->period)->where('submitted_by', $userId)->delete();
            }

            // $dateConvert =  $request->date;

            foreach ($studentids as $key => $val) {

                $reports = new Report;
                $reports->school_id = $request->school_id;
                $reports->class_id = $class_id;
                $reports->custom_class_id = $request->custm_cls_id;
                $reports->period = $request->period;
                $reports->date = $request->date;
                $reports->skill_area_id = $request->skillarea;
                $reports->skill_sports_id = $request->skillsports;
                $reports->technique_id = $request->technique;
                $reports->activity_id = $request->activity;
                $reports->student_id = $val;
                $reports->level = $levels[$val];
                $reports->submitted_by = $userId;
                $reports->status = 1;
                $reports->save();

            }

            ViewDart::updateOrCreate(
                [
                    'school_id' => $request->school_id,
                    'trainer_id' => $userId,
                    'period' => $request->period,
                    'custm_cls_id' => $request->custm_cls_id,
                    'skill_area_id' => $request->skillarea,
                    'skillsports_id' => $request->skillsports,
                    'technique_id' => $request->technique,
                    'activity_id' => $request->activity,
                    'date' => $request->date,
                ],
                [
                    'total_student' => count($studentids),
                    'present' => count($present),
                    'absent' => count($absent),
                ]
            );

            DB::commit();

            return redirect()->back()->with('success', 'Form submitted successfully!');

        } catch (\Exception $e) {

            DB::rollback();
            \Log::error('Error submission of view-dart: '.$e->getMessage());

            return redirect()->back()->with('error', 'Form submission failed!');
        }

    }

    /**
     * Date : 27-March-2026
     * Get Activities Gallary.
     * By Ashish
     * */
    public function ActivityGallary()
    {

        $title = 'Activities Gallary';
        $userId = Auth::id();

        if (Auth::user()->role_id == 3) {
            if (Session::get('SelectSchoolId')) {
                $schoolId = Session::get('SelectSchoolId');
            } else {
                $schoolId = DB::table('school_trainers')->where('trainer_id', $userId)->where('status', 1)->value('school_id');
            }
        } else {
            $schoolId = DB::table('school_reference')->where('school_user_id', $userId)->where('status', 1)->value('school_id');
        }

        $sportskills = Sport::orderBY('name', 'ASC')->get();
        $techniques = Technique::orderBY('name', 'ASC')->get();

        $classes = DB::table('custom_classes')
            ->join('class', 'class.id', '=', 'custom_classes.class_id')
            ->select('custom_classes.id', 'custom_classes.class_id', 'custom_classes.section',

                DB::raw("CASE 
	            WHEN custom_classes.nomenclature IS NOT NULL AND custom_classes.nomenclature <> '' 
	            THEN custom_classes.nomenclature 
	            ELSE class.name 
	          END AS classname")
            )
            ->WhereIn('custom_classes.school_id', [$schoolId])
            ->groupBy(
                'custom_classes.id',
                'custom_classes.class_id',
                'custom_classes.section',
                'custom_classes.nomenclature',
                'class.name',
                DB::raw("CASE 
				WHEN custom_classes.nomenclature IS NOT NULL AND custom_classes.nomenclature <> '' 
				THEN custom_classes.nomenclature 
				ELSE class.name 
			END")
            )
            ->orderBy('custom_classes.orders', 'ASC')
            ->get();

        $media = Media::where('school_id', $schoolId)->with('activity')->get();
        // echo"<pre>";print_r($media);exit();

        return view('activity.media.gallary', compact('title', 'classes', 'schoolId', 'media'));
    }

    public function uploadMedia(Request $request){
        $validator = Validator::make($request->all(), [
            'files' => 'required|array|min:1',
            'files.*' => 'required|file|mimes:jpeg,png,jpg,gif,mp4,mov,avi|max:10240',
            'school_id' => 'required|integer',
            'activity_id' => 'nullable|integer',
            'date' => 'required|date',
            'sclass' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => $validator->errors()->first(),
            ], 422);
        }

        $schoolId = $request->school_id;
        $activityId = $request->activity_id;
        $date = $request->date;

        // Parse class_id from sclass (format: id-class_id)
        $classParts = explode('-', $request->sclass);
        $classId = count($classParts) > 1 ? $classParts[1] : $classParts[0];

        $uploadedFiles = [];

        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                $extension = $file->getClientOriginalExtension();
                $fileSize = $file->getSize();
                $mimeType = $file->getMimeType();

                // Determine media type
                $mediaType = str_starts_with($mimeType, 'image/') ? 'image' : 'video';

                // Generate unique filename: activityID_timestamp_uniqid.extension
                $timestamp = time();
                $uniqid = uniqid();
                $filename = ($activityId ?? 'activity').'_'.$timestamp.'_'.$uniqid.'.'.$extension;

                // Target folder
                $destinationPath = public_path('assets/uploads/media');
                if (! file_exists($destinationPath)) {
                    mkdir($destinationPath, 0755, true);
                }

                // Move file
                $file->move($destinationPath, $filename);

                // Relative path for DB
                $dbPath = 'assets/uploads/media/'.$filename;

                // Save to DB
                $media = Media::create([
                    'school_id' => $schoolId,
                    'activity_id' => $activityId,
                    'class_id' => $classId,
                    'date' => $date,
                    'media_type' => $mediaType,
                    'file_path' => $dbPath,
                    'file_name' => pathinfo($filename, PATHINFO_FILENAME),
                    'file_size' => $fileSize,
                ]);

                $uploadedFiles[] = $media;
            }
        }

        return response()->json([
            'success' => true,
            'files' => $uploadedFiles,
        ]);
    }

    public function SubmitOtherDuty(Request $request)
    {

        $alldata = $request->all();
        $userId = Auth::id();

        $validator = Validator::make($request->all(), [
            'school_id' => 'required|integer|min:1',
            'other_class' => 'required',
            'period' => 'required|integer|min:1',
            'other_date' => 'required',
            'other_duty_activity' => 'required|integer|min:1',

        ]);

        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput();
        }

        // Report::where('school_id',$request->school_id)->where('custom_class_id',$request->custm_cls_id)->where('date',$request->date)->where('period',$request->period)->where('submitted_by',$userId)->delete();

        $myArray = explode('-', $request->other_class);

        $sid = $request->school_id;

        $TermMasterId = TermMaster::where('school_id', $sid)
            ->where('is_active', 1)
            ->whereDate('term_start_date', '<=', today())
            ->whereDate('term_end_date', '>=', today())
            ->value('id');

        $cnt = count($myArray);
        if ($cnt > 1) {
            $custm_cls_id = $myArray[0];
            $class_id = $myArray[1];
        } else {
            $class_id = $myArray[0];
        }

        DB::beginTransaction();

        $dateConvert = $request->other_date;

        try {

            $reports = new Report;
            $reports->school_id = $request->school_id;
            $reports->term_master_id = $TermMasterId;
            $reports->class_id = $class_id;
            $reports->custom_class_id = $custm_cls_id;
            $reports->period = $request->period;
            $reports->date = $dateConvert;
            $reports->other_duty_activity_id = $request->other_duty_activity;
            $reports->submitted_by = $userId;
            $reports->status = 1;
            $reports->save();

            ViewDart::create(
                [
                    'school_id' => $request->school_id,
                    'term_master_id' => $TermMasterId,
                    'trainer_id' => $userId,
                    'period' => $request->period,
                    'custm_cls_id' => $custm_cls_id,
                    'other_duties_id' => $request->other_duty_activity,
                    'date' => $request->other_date,
                ]
            );

            DB::commit();

            return redirect()->back()->with('success', 'Form submitted successfully!');

        } catch (\Exception $e) {

            DB::rollback();
            \Log::error('Error submission of view-dart: '.$e->getMessage());

            return redirect()->back()->with('error', 'Form submission failed!');

        }
    }

    public function SubmitFillDartNCS(Request $request)
    {

        $dateArray = explode(',', $request->date);
        $alldata = $request->all();
        $userId = Auth::id();

        $validator = Validator::make($request->all(), [
            'school_id' => 'required|integer|min:1',
            'sclass' => 'required',
            'period' => 'required|integer|min:1',
            'date' => 'required',
            'skillarea' => 'required|integer|min:1',
            'skillsports' => 'required|integer|min:1',
            'technique' => 'required|integer|min:1',
            'std_idd.*' => 'required',
            'activity' => 'required|integer|min:1',

        ]);

        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput();
        }

        $myArray = explode('-', $request->sclass);
        $cnt = count($myArray);
        if ($cnt > 1) {
            $class_id = $myArray[1];
        } else {
            $class_id = $myArray[0];
        }

        $studentids = $request->std_idd;
        $levels = $request->level;

        $sid = $request->school_id;

        $TermMasterId = TermMaster::where('school_id', $sid)
            ->where('is_active', 1)
            ->whereDate('term_start_date', '<=', today())
            ->whereDate('term_end_date', '>=', today())
            ->value('id');

        $present = $absent = [];
        foreach ($levels as $val) {
            if ($val == 0) {
                $absent[] = $val;
            } else {
                $present[] = $val;
            }
        }

        DB::beginTransaction();

        try {

            foreach ($dateArray as $datekey => $dateval) {

                foreach ($studentids as $key => $val) {
                    Report::where('school_id', $request->school_id)->where('custom_class_id', $request->custm_cls_id)->where('date', $dateval)->where('period', $request->period)->where('submitted_by', $userId)->delete();
                }

                // $dateConvert =  $request->date;

                foreach ($studentids as $key => $val) {
                    // Enable query logging
                    // DB::enableQueryLog();

                    $reports = new Report;
                    $reports->school_id = $request->school_id;
                    $reports->term_master_id = $TermMasterId;
                    $reports->class_id = $class_id;
                    $reports->custom_class_id = $request->custm_cls_id;
                    $reports->period = $request->period;
                    $reports->date = $dateval;
                    $reports->skill_area_id = $request->skillarea;
                    $reports->skill_sports_id = $request->skillsports;
                    $reports->technique_id = $request->technique;
                    $reports->activity_id = $request->activity;
                    $reports->student_id = $val;
                    $reports->level = $levels[$val];
                    $reports->submitted_by = $userId;
                    $reports->status = 1;
                    $reports->save();

                    // Print the last executed query
                    // echo "<pre>";
                    // print_r(DB::getQueryLog());

                    ViewDart::updateOrCreate(
                        [
                            'school_id' => $request->school_id,
                            'term_master_id' => $TermMasterId,
                            'trainer_id' => $userId,
                            'period' => $request->period,
                            'custm_cls_id' => $request->custm_cls_id,
                            'skill_area_id' => $request->skillarea,
                            'skillsports_id' => $request->skillsports,
                            'technique_id' => $request->technique,
                            'activity_id' => $request->activity,
                            'date' => $dateval,
                        ],
                        [
                            'total_student' => count($studentids),
                            'present' => count($present),
                            'absent' => count($absent),
                        ]
                    );

                }
            }

            DB::commit();

            return redirect()->back()->with('success', 'Form submitted successfully!');

        } catch (\Exception $e) {

            DB::rollback();
            \Log::error('Error submission of ncs-view-dart: '.$e->getMessage());

            return redirect()->back()->with('error', 'Form submission failed!');
        }

    }

    public function SubmitFillDartNCS_bk(Request $request)
    {

        $dateArray = explode(',', $request->date);
        $alldata = $request->all();
        $userId = Auth::id();

        // echo "<pre>";
        // print_r($dateArray);
        // print_r($alldata);
        // print_r($userId);
        // die('----');

        $validator = Validator::make($request->all(), [
            'school_id' => 'required|integer|min:1',
            'sclass' => 'required',
            'period' => 'required|integer|min:1',
            'date' => 'required',
            'skillarea' => 'required|integer|min:1',
            'skillsports' => 'required|integer|min:1',
            'technique' => 'required|integer|min:1',
            'std_idd.*' => 'required',
            'activity' => 'required|integer|min:1',

        ]);

        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput();
        }

        $myArray = explode('-', $request->sclass);
        $cnt = count($myArray);
        if ($cnt > 1) {
            $class_id = $myArray[1];
        } else {
            $class_id = $myArray[0];
        }

        $studentids = $request->std_idd;
        $levels = $request->level;

        foreach ($dateArray as $datekey => $dateval) {

            foreach ($studentids as $key => $val) {
                Report::where('school_id', $request->school_id)->where('custom_class_id', $request->custm_cls_id)->where('date', $dateval)->where('period', $request->period)->where('submitted_by', $userId)->delete();
            }

            // $dateConvert =  $request->date;

            foreach ($studentids as $key => $val) {
                // Enable query logging
                // DB::enableQueryLog();

                $reports = new Report;
                $reports->school_id = $request->school_id;
                $reports->class_id = $class_id;
                $reports->custom_class_id = $request->custm_cls_id;
                $reports->period = $request->period;
                $reports->date = $dateval;
                $reports->skill_area_id = $request->skillarea;
                $reports->skill_sports_id = $request->skillsports;
                $reports->technique_id = $request->technique;
                $reports->activity_id = $request->activity;
                $reports->student_id = $val;
                $reports->level = $levels[$val];
                $reports->submitted_by = $userId;
                $reports->status = 1;
                $reports->save();

                // Print the last executed query
                // echo "<pre>";
                // print_r(DB::getQueryLog());

            }

        }

        return redirect()->back()->with('success', 'Form submitted successfully!');

    }

    public function StudentReport(Request $request)
    {
        $title = 'Student Report';
        // $studentId = $request->sid;

        $studentId = 11;

        $getReport = DB::table('reports')
            ->select('student_name', 'gender', 'dob', 'email_id', 'reports.*', 'class.name as classname', 'section', 'title', 'learning_outcomes', 'level_name', 'levels.orders as rating')
            ->join('students', 'students.id', '=', 'reports.student_id')
            ->join('custom_classes', 'custom_classes.id', '=', 'reports.custom_class_id')
            ->join('class', 'class.id', '=', 'reports.class_id')
            ->join('activity', 'activity.id', '=', 'reports.activity_id')
            ->join('levels', 'levels.id', '=', 'reports.level')
            ->where('student_id', $studentId)
            ->get();

        $getSports = DB::table('reports')
            ->select('skill_sports_id', 'sports.name as sportsskillname', DB::raw('count(*) as total'))
            ->join('sports', 'sports.id', '=', 'reports.skill_sports_id')
            ->groupBy('skill_sports_id')
            ->where('student_id', $studentId)
            ->get();

        $getSkills = [];

        foreach ($getSports as $key => $val) {
            $getSkills[] = DB::table('reports')
                ->select('title', 'learning_outcomes', 'level_name', 'levels.orders as rating', 'skill_sports_id')
                ->join('activity', 'activity.id', '=', 'reports.activity_id')
                ->join('levels', 'levels.id', '=', 'reports.level')
                ->where('student_id', $studentId)
                ->where('skill_sports_id', $val->skill_sports_id)
                ->get();

        }

        // SELECT skill_sports_id as total FROM `reports` WHERE student_id = 11 GROUP BY skill_sports_id;
        return view('fill-darts.reports', compact('title', 'getReport', 'getSports', 'getSkills'));

    }

    public function ViewDart(Request $request)
    {

        $title = 'View DART';
        $userId = Auth::id();
        $name = Auth::user()->name;

        // $SchoolTrainers = DB::table('school_trainers')->where('trainer_id',$userId)->where('status', 1)->pluck('school_id');
        // $schools = School::WhereIn('id', $SchoolTrainers)->orderBY('school_name','ASC')->get();
        // return view('fill-darts.view-dart',compact('title', 'schools'));

        $getTrainerReport = DB::table('reports')
            ->select('date', 'period', 'class.name as classname', 'section', 'title')
            ->join('custom_classes', 'custom_classes.id', '=', 'reports.custom_class_id')
            ->join('class', 'class.id', '=', 'reports.class_id')
            ->join('activity', 'activity.id', '=', 'reports.activity_id')
            ->groupBy(['custom_class_id', 'date'])
            ->where('submitted_by', $userId);
        // ->get();

        $count = $getTrainerReport->count();
        $results = $getTrainerReport->paginate(40);

        return view('fill-darts.view-dart', compact('title', 'getTrainerReport', 'name', 'count', 'results'));

    }

    public function ViewDartByClass(Request $request)
    {

        $getDataByClass = DB::table('students')
            ->select('id', 'student_name', 'gender', 'dob', 'email_id')
            ->where('school_id', $request->school_id)
            ->where('class_id', $request->class_id)
            ->where('custom_class_id', $request->custm_cls_id)
            ->get();

        return Response::json(['success' => true, 'result' => $getDataByClass]);

    }

    public function getFillDARTSkillArea(Request $request)
    {

        $userId = Auth::id();
        $date = $request->input('date_id');
        // Convert the date to the desired format (dd/mm/yyyy)
        // $formattedDate = \Carbon\Carbon::createFromFormat('Y-m-d', $date)->format('d/m/Y');
        $formattedDate = $date;

        $userId = Auth::id();
        $DataAlreadyExistORNOT = DB::table('reports')
            ->select('reports.*')
            ->where('school_id', $request->school_id)
            ->where('date', "$formattedDate")
            ->where('custom_class_id', $request->custom_class_id)
            ->where('period', $request->period_id)
            ->where('submitted_by', $userId)
            ->get();

        /*$skillarea = DB::table('class_skillarea')
            ->leftjoin('skillareas','skillareas.id', '=' ,'class_skillarea.skillarea_id')
            ->select('skillareas.name','skillareas.id')
            ->where('class_skillarea.class_id', $request->class_id)->orderBy('skillareas.name', 'ASC')
            ->get();*/

        $skillarea = DB::table('skillareas')
            ->select('skillareas.name', 'skillareas.id')
            ->where('status', 1)
            ->orderBy('skillareas.name', 'ASC')
            ->get();

        $sarea = '<option value="">--select--</option>';

        if (! empty($sarea)) {
            foreach ($skillarea as $skill) {
                $sarea .= '<option value="'.$skill->id.'">'.$skill->name.'</option>';
            }
        }

        if (count($DataAlreadyExistORNOT) > 0) {
            return Response::json(['success' => true, 'alreadyexist' => true, 'result' => $DataAlreadyExistORNOT, 'skillarea' => $sarea]);

        } else {

            /*$skillarea = DB::table('class_skillarea')
            ->leftjoin('skillareas','skillareas.id', '=' ,'class_skillarea.skillarea_id')
            ->select('skillareas.name','skillareas.id')
            ->where('class_skillarea.class_id', $request->class_id)->orderBy('skillareas.name', 'ASC')
            ->get();*/

            $skillarea = DB::table('skillareas')
                ->select('skillareas.name', 'skillareas.id')
                ->where('status', 1)
                ->orderBy('skillareas.name', 'ASC')
                ->get();

            $sarea = '<option value="">--select--</option>';

            if (! empty($sarea)) {
                foreach ($skillarea as $skill) {
                    $sarea .= '<option value="'.$skill->id.'">'.$skill->name.'</option>';
                }
            }

            return Response::json(['success' => true, 'alreadyexist' => false, 'skillarea' => $sarea]);

        }

    }

    public function ParisOlympics()
    {
        $title = 'Paris 2024';

        return view('fill-darts.paris-medals', compact('title'));
    }

    public function TrainerActivity(Request $request)
    {

        $alldata = $request->all();
        $userId = Auth::id();

        // echo "<pre>";
        // print_r($alldata);
        // die('---jai shree shaym---');

        $validator = Validator::make($request->all(), [
            'remarks' => 'required',
            'activity_type' => 'required',
        ]);

        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput();
        }

        $date = date('Y-m-d');

        $TrainerActiviy = new TrainerActivity;
        $TrainerActiviy->date = $date;
        $TrainerActiviy->activity_type = $request->activity_type;
        $TrainerActiviy->trainer_id = $userId;
        $TrainerActiviy->activity = $request->remarks;
        $TrainerActiviy->status = 1;
        $TrainerActiviy->save();

        return redirect()->back()->with('success', 'Form submitted successfully!');

    }

    public function termsExam(Request $request)
    {
        $title = 'Terms Exam Import';

        return view('fill-darts.term-exam-import-data', compact('title'));
    }

    public function termsExamImportData(Request $request)
    {
        // Validate the uploaded file
        $request->validate([
            'file' => 'required|mimes:xlsx,xls',
        ]);

        // Get the uploaded file
        $file = $request->file('file');

        // Process the Excel file
        Excel::import(new TermExamImportData, $file);

        return redirect()->back()->with('success', 'Excel file imported successfully!');
    }

    /**
     * 05-02-2026
     * view Dart Updatiion of term filters.
     * */
    public function viewSchoolDart(Request $request)
    {

        try {

            $title = 'View Dart';
            $SchoolUserId = Auth::id();
            $role_id = Auth::user()->role_id;

            if (! in_array($role_id, [2, 3, 4])) {
                abort(403, 'Unauthorized access. Only school can access this section.');
            }

            if ($role_id == 3) {
                if (Session::get('SelectSchoolId')) {
                    $school_id = Session::get('SelectSchoolId');
                } else {
                    $SchoolTrainers = DB::table('school_trainers')
                        ->join('schools', 'schools.id', '=', 'school_trainers.school_id')
                        ->select('schools.school_name', 'schools.id', 'schools.logo')
                        ->where('school_trainers.trainer_id', $userId)->where('school_trainers.status', 1)->get();
                    $school_id = $SchoolTrainers[0]->id;
                }
            } else {

                $school_id = DB::table('school_reference')->where('school_user_id', $SchoolUserId)->where('status', 1)->value('school_id');
            }

            $school = School::find($school_id);
            $trainerList = $school->getTrainers; // ->where('status',1);
            foreach ($trainerList as $trainer) {
                $trainer->name = User::where('id', $trainer->trainer_id)->orderBy('name')->first()->name;
            }

            $classList = $school->getClasses;
            foreach ($classList as $class) {
                // $class->name = Sclass::where('id', $class->class_id)->orderBy('name')->first()->name;
                $originalClass = Sclass::where('id', $class->class_id)->orderBy('orders')->first();
                $class->name = ! empty($class->nomenclature) ? $class->nomenclature : ($originalClass ? $originalClass->name : null);
            }
            $classList = $classList->sortBy('orders')->values();

            $TermMasterId = $this->getTermId($school_id);

            $year = date('Y');
            $month = date('m');
            $today = Carbon::today()->toDateString();
            if ($month < 4) {
                $academicYear = ($year - 1).'-'.$year;
            } else {
                $academicYear = $year.'-'.($year + 1);
            }

            $terms = TermMaster::where('school_id', $school_id)
                ->where('is_active', 1)
                ->where('academic_year', $academicYear)
                ->get();

            $filteredTerms = $terms->map(function ($term) {
                $term->name = $term->term_name;

                return $term;
            });

            $ViewDartQuery = DB::table('view_dart')
                ->select('users.name', 'view_dart.*')
                ->join('users', 'users.id', '=', 'view_dart.trainer_id')
                ->where('view_dart.school_id', $school_id)
                ->orderBy('date', 'desc');

            $filteredQuery = clone $ViewDartQuery;

            if ($request->has('search') && $request->search['value']) {
                $searchValue = $request->search['value'];
                $filteredQuery->where('users.name', 'like', "%{$searchValue}%");
            }

            if ($request->filled('term')) {
                $termRange = $this->getTermRange($request->term);
                if ($termRange) {
                    $filteredQuery->whereBetween('date', [
                        $termRange->term_start_date,
                        $termRange->term_end_date,
                    ]);
                }
            }
            $totalRecords = DB::table('view_dart')
                ->where('school_id', $school_id)
                ->count();

            $filteredRecords = (clone $filteredQuery)->count();

            if ($request->has('order')) {
                $columnIndex = $request->input('order.0.column');
                $columnName = $request->input("columns.$columnIndex.data");
                $orderDirection = $request->input('order.0.dir');
                $filteredQuery->orderBy($columnName, $orderDirection);
            }

            $start = $request->input('start', 0);
            $length = $request->input('length', 100);

            if ($length != -1) {
                $filteredQuery->skip($start)->take($length);
            }

            $ViewDartData = $filteredQuery->get();

            $data = $ViewDartData->map(function ($row) {
                return [
                    'name' => $row->name,
                    'date' => date('d-m-Y', strtotime($row->date)),
                    'period' => $row->period,
                    'classandsec' => Helper::getClassAndSection($row->custm_cls_id) ?? '---',
                    'skillareas' => Helper::getSkillArea($row->skill_area_id) ?? '---',
                    'sports' => Helper::getSports($row->skillsports_id) ?? '---',
                    'techniques' => Helper::getTechnique($row->technique_id) ?? '---',
                    'title' => $this->getActivityTitle($row),
                    'present_count' => $row->present ?? '---',
                    'absent_count' => $row->absent ?? '---',
                    'data' => $row, // original data
                ];
            });

            // Return the custom data in the response
            if ($request->ajax()) {
                return response()->json([
                    'draw' => intval($request->draw),
                    'recordsTotal' => $totalRecords,
                    'recordsFiltered' => $filteredRecords,
                    'data' => $data,
                ]);
            }

            return view('fill-darts.viewDart', compact('title', 'trainerList', 'classList', 'filteredTerms', 'TermMasterId'));

        } catch (\Exception $e) {

            \Log::error('Error while Retrival of view-dart: '.$e->getMessage());

            return redirect()->back()->with('error', 'Form submission failed!');
        }

    }

    private function getTermRange($termId)
    {
        return DB::table('term_masters')
            ->where('id', $termId)
            ->select('term_start_date', 'term_end_date')
            ->first();
    }

    private function getActivityTitle($row)
    {
        if (empty($row->activity_id)) {
            return Helper::getOtherDuties($row->other_duties_id);
        }

        $activitytitle = Helper::getActivity($row->activity_id);
        $classSection = Helper::getClassAndSection($row->custm_cls_id);
        $skillareas = Helper::getSkillArea($row->skill_area_id);
        $sports = Helper::getSports($row->skillsports_id);
        $techniques = Helper::getTechnique($row->technique_id);

        return '<a href="javascript:void(0)" onclick="modelContent('.$row->activity_id.', \''.$skillareas.'\', \''.$sports.'\', \''.$techniques.'\', \''.$classSection.'\')">'.$activitytitle.'</a>';
    }
}
