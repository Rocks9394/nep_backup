<?php

namespace App\Http\Controllers\NativeApi;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Helpers\Helper;
use App\Models\School;
use Carbon\Carbon;
use App\Models\Activity;
use Illuminate\Support\Facades\DB;
use Response;
use Session;
use Illuminate\Support\Facades\Cookie;
use App\Models\TermMaster;
use App\Traits\ReportHelperTrait;
use DateTime;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use App\Helpers\SwitchUser;
use Illuminate\Contracts\View\Factory as ViewFactory;


class StudentProfileController extends Controller
{
    use ReportHelperTrait;


    public function studentProfile(Request $request) {
         
        $student = Auth::guard('student-api')->user();
        $student->load(['school', 'class']);

        $className = Helper::changeToRoman($student->custom_class_id);

        $normalizedData = [
            'user_id'      => $student->id,
            'name'         => $student->student_name,
            'email'        => $student->email_id,
            'phone'        => $student->mobile ?? null,
            'gender'       => $student->gender,
            'reg_id'       => $student->user_id, 
            'role_id'      => 5, 
            'account_type' => 'student', 
            'avatar'       => $student->profile_picture  ? asset('assets/uploads/profilePictures/student/' . $student->profile_picture) : null,

            'schools'      => $student->school ? [[
                'id'   => $student->school->id,
                'name' => $student->school->school_name,
                'logo' => $student->school->logo  ? asset('logo/' . $student->school->logo)  : null,
            ]] : [],

            'metadata'     => [
                'dob'           => $student->dob ?? '',
                'qualification' => $className ?? null,
                'rollno'    => $student->rollno,
                'custom_class_id' => $student->custom_class_id,
                'apaarId' =>   $student->apaarId,
                'domicile' =>  $student->domicile,
                'hobbies'  =>   $student->hobbies,
            ]
        ];

        return response()->json([
            'status'       => true,
            'account_type' => 'student',
            'data'         => $normalizedData 
        ]);
    }

    // public function dashboard(Request $request){

    //     $studentId = Auth::guard('student-api')->user()->id;
    //     $currentDate = Carbon::now()->format('Y/m/d');
    //     $baseIconUrl = 'https://nep.goforfit.in/uploads/BatteryOfTests/';

    //     $studentData = DB::table('students')        
    //     ->join('schools', 'schools.id', '=' , 'students.school_id')
    //     ->leftJoin('custom_classes', 'students.custom_class_id', '=', 'custom_classes.id')
    //     ->join('class', 'custom_classes.class_id', '=', 'class.id')
    //     ->select(
    //         'schools.school_name as school_name', 
    //         'schools.id as school_id', 
    //         'students.student_name', 
    //         'students.class_id',
    //         'students.custom_class_id',
    //         'students.gender', 
    //         'students.dob',
    //         'students.profile_picture',
    //         'custom_classes.section',
    //         'students.rollno'
    //     )
    //      ->whereIn('students.status',['active','promoted'])
    //     ->where('students.id', $studentId)
    //     ->first();

    //     $dob    = Carbon::parse($studentData->dob);
    //     $studentAge   = $dob->age;        
    //     $ageGender = $studentAge . strtolower(substr($studentData->gender, 0, 1));

    //     $SchoolId = $studentData->school_id;
    //     $classId = $studentData->class_id;

    //     $className = Helper::changeToRoman($studentData->custom_class_id);
    //     $studentData->className = $className;


    //     $selectedTermId = $request->query('term_id') ?? TermMaster::where('school_id', $SchoolId) 
    //     ->where('is_active', 1)
    //     ->whereDate('term_start_date', '<=', today())
    //     ->whereDate('term_end_date', '>=', today())
    //     ->value('id');


    //     // $TermMasterId =  $this->getTermId($SchoolId);

    //     $bmiRecord = DB::table('SeniorTestResults as str')
    //     ->select('str.height', 'str.weight', 'str.score', 'str.level as Level')
    //     ->where('str.TestTypeID', 18)
    //     ->where('str.StudentID', $studentId)
    //     ->where('str.TermId', $selectedTermId)
    //     ->orderBy('str.ResultId', 'desc')
    //     ->limit(1)
    //     ->first();

    //     $getBmiBenchmark = $getBmiBenchmark =  $this->getBmiBenchmark($ageGender);
        
    //     // dd($bmiRecord);
    //     $helper = new \App\Helpers\Helper();
    //     $bmiData = (array) $bmiRecord;
    //     $bmiSuggestion = $helper->getBmiMessage($bmiData, $ageGender);

    //     $class = DB::table('custom_classes')
    //     ->join('class','class.id','=','custom_classes.class_id')
    //     ->select('custom_classes.id','class_id','section',
    //         DB::raw("CASE 
    //             WHEN custom_classes.nomenclature IS NOT NULL AND custom_classes.nomenclature <> '' 
    //             THEN custom_classes.nomenclature 
    //             ELSE class.name 
    //         END AS classname")
    //     )
    //     ->where('class.id', $classId)
    //     ->Where('school_id', $SchoolId)
    //     ->orderBy('custom_classes.orders', 'ASC')
    //     ->get();

    //     $fmsApplicable = DB::table('class_fitness_tests')->where('class_id', $classId)->pluck('test_type_id')->toArray();

    //     $fmsTestData = DB::table('TestTypeMaster')
    //     ->join('skill_reports', 'skill_reports.TestTypeMasterID', '=', 'TestTypeMaster.TestTypeID')
    //     ->join('skillreport_skilltype_termtype_mapping as sst', function ($join) use ($studentId, $selectedTermId) {
    //         $join->on('sst.skill_report_id', '=', 'skill_reports.id')
    //             ->where('sst.student_id', $studentId)
    //             ->where('sst.term_master_id', $selectedTermId);
    //     })
    //     ->select(
    //         'TestTypeMaster.TestTypeID',
    //         'skill_reports.id as skillId',
    //         'skill_reports.skill_name',
    //         'skill_reports.icons',
    //         DB::raw("CONCAT('$baseIconUrl', skill_reports.icons) as icons"),
    //         DB::raw('COUNT(sst.id) as score')
    //     )
    //     ->whereIn('TestTypeMaster.TestTypeID', $fmsApplicable)
    //     ->groupBy(
    //         'TestTypeMaster.TestTypeID',
    //         'skill_reports.id',
    //         'skill_reports.skill_name',
    //         'skill_reports.icons'
    //     )
    //     ->get();

    //     $fmsRecommendations = DB::table('fms_recommendations')
    //     ->select('skill_reports_id', 'outcomes', 'recommendations')
    //     ->get()
    //     ->groupBy('skill_reports_id');

        
    //     foreach ($fmsTestData as $item) {
    //         $count = $item->score;

    //         if ($count == 1) {
    //             $item->outcome = 'Emerging';
    //         } elseif ($count == 2) {
    //             $item->outcome = 'Developing';
    //         } elseif ($count == 3) {
    //             $item->outcome = 'Acquired';
    //         } elseif ($count == 4) {
    //             $item->outcome = 'Advanced';
    //         } elseif ($count == 5) {
    //             $item->outcome = 'Accomplished';
    //         } else {
    //             $item->outcome = 'N.A.';
    //         }

    //         $item->recommendation = collect($fmsRecommendations[$item->skillId] ?? [])
    //         ->firstWhere('outcomes', $item->outcome)
    //         ->recommendations ?? 'No recommendation available';
                
    //     }



    //     $fitnessTest = DB::table('SeniorTestResults as str')
    //         ->join('skill_reports', 'skill_reports.id', '=', 'str.TestTypeID')
    //         ->join('TestTypeMaster','TestTypeMaster.TestTypeID','=', 'skill_reports.TestTypeMasterID')
    //         ->select(
    //             'str.SchoolID',
    //             'str.StudentID',
    //             'str.TermId',
    //             'str.TestTypeID',
    //             'str.Score',
    //             'str.height',
    //             'str.weight',
    //             'str.level',                
    //             'skill_reports.skill_name',
    //             'skill_reports.icons',
    //             DB::raw("CONCAT('$baseIconUrl', skill_reports.icons) as icons"),
    //             'TestTypeMaster.ScoreUnit',
    //             'TestTypeMaster.ScoreCriteria'         
    //         )
    //         ->where('str.StudentID', $studentId)
    //         ->where('str.TermId', $selectedTermId)
    //         ->whereNotIn('str.TestTypeID', [18])
    //         ->get();


    //     $levelLabels = [
    //         'L0' => "Inadequate",
    //         'L1' => "Work Harder",
    //         'L2' => "Must Improve",
    //         'L3' => "Can do Better",
    //         'L4' => "Good",
    //         'L5' => "Very Good",
    //         'L6' => "Athletic",
    //         'L7' => "Sports Fit",
    //         'L8' => "Beyond L7",
    //     ];

    //     // $levelLabels1 = [
    //     //     'L0' => "Inadequate",
    //     //     'L1' => "Very Low",
    //     //     'L2' => "Low",
    //     //     'L3' => "Developing",
    //     //     'L4' => "Moderate",
    //     //     'L5' => "Good",
    //     //     'L6' => "High",
    //     //     'L7' => "Excellent",
    //     //     'L8' => "Beyond L7",
    //     // ];
        


    //     $categories_id2 = [];
    //     $categoty = "";

    //     if(in_array($studentData->class_id, [1, 2, 3])){
    //         $categories_id2 = [6,2];
    //     }else{
    //         $categories_id2 = [3,10,12,11,8,9,5,4,15];
    //     }
    //     if($studentData->gender == 'Male'){
    //         $categoty = "Boys";
    //     }else{
    //         $categoty = "Girls";
    //     }

    //     $getFitnessBenchmark = $this->getBenchmark($studentAge, $categoty, $categories_id2)->keyBy('skill_name');

    //     $recommendations = DB::table('fitnessRecommandation')
    //         ->select('skill_reports_id', 'level', 'recommendations')
    //         ->get()
    //         ->groupBy(function ($item) {
    //             return $item->skill_reports_id . '_' . $item->level;
    //         });

    //     $fitnessTest->map(function ($item) use ($levelLabels, $getFitnessBenchmark, $recommendations) {

    //         $normalizedScore = $this->formatValue($item->Score, $item->ScoreUnit);
    //         $item->Score = $normalizedScore ?? null;

    //         $currentLevelKey = $item->level;
    //         $num = (int) str_replace('L', '', $currentLevelKey);
    //         $nextLevelKey = 'L' . ($num + 1);

    //         $item->levelOutcome = $levelLabels[$currentLevelKey] ?? 'Unknown';

    //         $item->nextGoal = isset($levelLabels[$nextLevelKey]) ? [
    //             'next_level'    => $nextLevelKey, 
    //             'next_outcome'  => $levelLabels[$nextLevelKey],
    //             'next_score'    => ''
    //         ] : null;

    //         $key = $item->TestTypeID . '_' . $currentLevelKey;

    //         $item->recommendation = $recommendations[$key][0]->recommendations ?? 'No recommendation available';

    //         $skillBenchmark = $getFitnessBenchmark->get($item->skill_name);

    //         if ($skillBenchmark && isset($skillBenchmark->ranges)) {
    //             $ranges = $skillBenchmark->ranges;

    //             if ($item->nextGoal) {
    //                 $item->nextGoal['next_score'] = $ranges[$nextLevelKey] ?? 'Already Reached Maximum';
    //             }

    //             $item->ultimateGoal = [
    //                 'ultimate_level' => 'L7', 
    //                 'ultimate_goal' => $levelLabels['L7'], 
    //                 'ultimate_score' => $ranges['L7'] ?? 'N.A.'
    //             ];

    //         } else {
    //             $item->nextLevelScore = 'N.A';
    //             $item->ultimate_goal = 'N.A.';
    //             $item->ultimate_score = 'N.A.';
    //         }

    //         return $item;
    //     });


    //     $terms = TermMaster::select('id as term_id','term_name','academic_year','term_start_date','term_end_date')->where('school_id', $SchoolId)->where('is_active', 1)->get();

    //     return response()->json([
    //         'status' => true,
    //         'selected_term_id' => (int)$selectedTermId,
    //         'data' => [
    //             'student_profile' => $studentData,
    //             'age'             => $studentAge,
    //             'bmi_report'      => [
    //                 'latest'      => $bmiRecord,
    //                 'bmi_benchmark' => $getBmiBenchmark,
    //                 'bmiSuggestion' => $bmiSuggestion['message'],
    //                 'bmi_icons'   =>[
    //                     'height' => rtrim((string) config('app.url'), '/') . '/assets/imgs/height-icon.jpg',
    //                     'weight' => 'https://nep.goforfit.in/assets/imgs/weight-icon.png'
    //                 ],
    //             ],
    //             'fms_tests'       => $fmsTestData,
    //             'fitness_tests'   => $fitnessTest,
    //             'academic_terms'  => $terms,
    //             'selectedTermId'  => $selectedTermId,
    //             'getFitnessBenchmark' => $getFitnessBenchmark
    //         ]
    //     ], 200);
    // }

    public function dashboard(Request $request)
    {
        $authStudent = Auth::guard('student-api')->user();
        if (!$authStudent || !$authStudent->tokenCan('student')) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthenticated student session.',
            ], 401);
        }

        $baseStudentId = (int) $authStudent->id;
        $baseIconUrl = rtrim((string) config('app.url'), '/') . '/uploads/BatteryOfTests/';

        $baseStudent = $this->fetchDashboardStudent($baseStudentId);
        if (!$baseStudent) {
            return $this->buildDashboardResponse(
                false,
                null,
                null,
                0,
                collect(),
                'Student record not found.',
                404
            );
        }

        $schoolId = (int) $baseStudent->school_id;
        $terms = TermMaster::select('id as term_id', 'term_name', 'academic_year', 'term_start_date', 'term_end_date')
            ->where('school_id', $schoolId)
            ->where('is_active', 1)
            ->get();

        $fallbackProfile = clone $baseStudent;
        $fallbackProfile->className = null;
        $fallbackProfile->rollno = 'N/A';

        $rawTermId = $request->query('term_id');
        $isMissingTerm = ($rawTermId === null || $rawTermId === '' || strtolower((string) $rawTermId) === 'null');

        if ($isMissingTerm) {
            $selectedTermId = TermMaster::where('school_id', $schoolId)
                ->where('is_active', 1)
                ->whereDate('term_start_date', '<=', today())
                ->whereDate('term_end_date', '>=', today())
                ->value('id');

            if (!$selectedTermId) {
                return $this->buildDashboardResponse(
                    false,
                    null,
                    $fallbackProfile,
                    0,
                    $terms,
                    'No active term found for this school.',
                    200,
                    true
                );
            }
            $selectedTermId = (int) $selectedTermId;
        } else {
            if (!is_numeric($rawTermId) || (int) $rawTermId <= 0) {
                return $this->buildDashboardResponse(
                    false,
                    null,
                    $fallbackProfile,
                    0,
                    $terms,
                    'Selected term not found.',
                    404
                );
            }

            $selectedTermId = (int) $rawTermId;
            $termExists = TermMaster::where('id', $selectedTermId)
                ->where('school_id', $schoolId)
                ->where('is_active', 1)
                ->exists();

            if (!$termExists) {
                return $this->buildDashboardResponse(
                    false,
                    $selectedTermId,
                    $fallbackProfile,
                    0,
                    $terms,
                    'Selected term not found.',
                    404
                );
            }
        }

        $switchedUserId = SwitchUser::switchuser($baseStudentId, $selectedTermId);
        $studentData = $switchedUserId ? $this->fetchDashboardStudent((int) $switchedUserId) : null;

        if (!$studentData) {
            return $this->buildDashboardResponse(
                false,
                $selectedTermId,
                $fallbackProfile,
                0,
                $terms,
                'This student is not present in this session, so data is not available.',
                200,
                true
            );
        }

                $targetStudentId = (int) $switchedUserId;
        $classId = (int) $studentData->class_id;
        $isCwsn = (string) ($studentData->is_pwd ?? '0') === '1' && $classId >= 5 && $classId <= 12;

        $studentData->className = !empty($studentData->custom_class_id)
            ? Helper::changeToRoman($studentData->custom_class_id)
            : null;
        $studentData->rollno = ($studentData->rollno !== null && $studentData->rollno !== '')
            ? $studentData->rollno
            : 'N/A';

        $studentAge = !empty($studentData->dob) ? Carbon::parse($studentData->dob)->age : 0;
        $genderLower = strtolower(trim((string) ($studentData->gender ?? '')));
        $isMale = in_array($genderLower, ['male', 'm', 'boy', 'boys'], true);
        $studentGender = $isMale ? 'Boys' : 'Girls';
        $ageGender = $studentAge . ($isMale ? 'm' : 'f');

        $bmiTestTypeId = $isCwsn ? 33 : 18;
        $bmiRecord = DB::table('SeniorTestResults as str')
            ->select('str.height', 'str.weight', 'str.score', 'str.level as Level')
            ->where('str.TestTypeID', $bmiTestTypeId)
            ->where('str.StudentID', $targetStudentId)
            ->where('str.TermId', $selectedTermId)
            ->orderBy('str.ResultId', 'desc')
            ->limit(1)
            ->first();

        $helper = new Helper();
        if ($isCwsn) {
            $cwsnBmiRow = DB::table('cwsn_fitness_benchmarks')
                ->where('test_type_id', 1040)
                ->where('age', $studentAge)
                ->where('gender', $studentGender)
                ->first();

            if ($cwsnBmiRow) {
                $formatBmiBand = static function (?string $range): string {
                    if ($range === null || trim($range) === '') {
                        return 'N/A';
                    }
                    $clean = str_replace(' ', '', $range);
                    if (str_contains($clean, '-')) {
                        [$min, $max] = explode('-', $clean, 2);
                        return "{$min} ≤ BMI < {$max}";
                    }
                    return "BMI = {$clean}";
                };

                $getBmiBenchmark = [
                    'UW' => 'BMI < ' . $cwsnBmiRow->very_lean,
                    'N'  => $formatBmiBand($cwsnBmiRow->hfz),
                    'OW' => $formatBmiBand($cwsnBmiRow->ni),
                    'OB' => 'BMI ≥ ' . $cwsnBmiRow->health_risk,
                ];
            } else {
                $getBmiBenchmark = $this->getBmiBenchmark($ageGender);
            }

            if ($bmiRecord) {
                $bmiHealthyZone = $this->getHealthyZone((object) [
                    'TestTypeMasterID' => 1040,
                    'TestTypeID'       => 33,
                    'Score'            => $bmiRecord->score,
                    'RightScore'       => null,
                ], $studentAge, $studentGender);

                if (empty($bmiRecord->Level) || $bmiRecord->Level === 'N.A.') {
                    $bmiRecord->Level = $bmiHealthyZone['bmiLevel'] ?? null;
                }
                $bmiSuggestionMessage = $bmiHealthyZone['outcomes'] ?? null;
            } else {
                $bmiSuggestionMessage = null;
            }
        } else {
            $getBmiBenchmark = $this->getBmiBenchmark($ageGender);
            $bmiData = (array) ($bmiRecord ?? []);
            $bmiSuggestion = $helper->getBmiMessage($bmiData, $ageGender);
            $bmiSuggestionMessage = $bmiSuggestion['message'] ?? null;
        }

        $fmsApplicable = !$isCwsn
            ? DB::table('class_fitness_tests')
                ->where('class_id', $classId)
                ->pluck('test_type_id')
                ->toArray()
            : [];
        $hasFms = count($fmsApplicable) > 0;

        $fmsTestData = $hasFms ? DB::table('TestTypeMaster')
            ->join('skill_reports', 'skill_reports.TestTypeMasterID', '=', 'TestTypeMaster.TestTypeID')
            ->join('skillreport_skilltype_termtype_mapping as sst', function ($join) use ($targetStudentId, $selectedTermId) {
                $join->on('sst.skill_report_id', '=', 'skill_reports.id')
                    ->where('sst.student_id', $targetStudentId)
                    ->where('sst.term_master_id', $selectedTermId);
            })
            ->select(
                'TestTypeMaster.TestTypeID',
                'skill_reports.id as skillId',
                'skill_reports.skill_name',
                'skill_reports.icons',
                DB::raw('COUNT(sst.id) as score')
            )
            ->whereIn('TestTypeMaster.TestTypeID', $fmsApplicable)
            ->groupBy(
                'TestTypeMaster.TestTypeID',
                'skill_reports.id',
                'skill_reports.skill_name',
                'skill_reports.icons'
            )
            ->get() : collect();

        $fmsRecommendations = $hasFms ? DB::table('fms_recommendations')
            ->select('skill_reports_id', 'outcomes', 'recommendations')
            ->get()
            ->groupBy('skill_reports_id') : collect();

        foreach ($fmsTestData as $item) {
            $iconName = trim((string) ($item->icons ?? ''));
            $item->icons = $iconName !== '' ? $baseIconUrl . $iconName : null;

            $count = $item->score;
            if ($count == 1) {
                $item->outcome = 'Emerging';
            } elseif ($count == 2) {
                $item->outcome = 'Developing';
            } elseif ($count == 3) {
                $item->outcome = 'Acquired';
            } elseif ($count == 4) {
                $item->outcome = 'Advanced';
            } elseif ($count == 5) {
                $item->outcome = 'Accomplished';
            } else {
                $item->outcome = 'N.A.';
            }

            $item->recommendation = collect($fmsRecommendations[$item->skillId] ?? [])
                ->firstWhere('outcomes', $item->outcome)
                ->recommendations ?? 'No recommendation available';
        }

        $fitnessTest = DB::table('SeniorTestResults as str')
            ->join('skill_reports', 'skill_reports.id', '=', 'str.TestTypeID')
            ->join('TestTypeMaster', 'TestTypeMaster.TestTypeID', '=', 'skill_reports.TestTypeMasterID')
            ->select(
                'str.SchoolID',
                'str.StudentID',
                'str.TermId',
                'str.TestTypeID',
                'str.Score',
                'str.LeftScore',
                'str.RightScore',
                'str.height',
                'str.weight',
                'str.level',
                'skill_reports.skill_name',
                'skill_reports.TestTypeMasterID',
                'skill_reports.icons',
                'TestTypeMaster.TestCategoryID',
                'TestTypeMaster.ScoreUnit',
                'TestTypeMaster.ScoreCriteria'
            )
            ->where('str.StudentID', $targetStudentId)
            ->where('str.TermId', $selectedTermId)
            ->whereNotIn('str.TestTypeID', [18, 33])
            ->get();

        if ($isCwsn) {
            $cwsnRows = DB::table('cwsn_fitness_benchmarks')
                ->where('age', $studentAge)
                ->where('gender', $studentGender)
                ->where('test_type_id', '!=', 1040)
                ->get();

            $cwsnByType = $cwsnRows->keyBy('test_type_id');
            $getFitnessBenchmark = $cwsnRows->mapWithKeys(function ($row) {
                return [
                    $row->test_name => [
                        'skill_name'    => $row->test_name,
                        'unit'          => $row->unit,
                        'ScoreCriteria' => $row->score_criteria,
                        'ranges'        => [
                            'very_lean'   => $row->very_lean,
                            'ni'          => $row->ni,
                            'afz'         => $row->afz,
                            'hfz'         => $row->hfz,
                            'health_risk' => $row->health_risk,
                        ],
                    ],
                ];
            });

            $zoneLabels = [
                'HFZ' => 'Healthy Fitness Zone',
                'AFZ' => 'Acceptable Zone',
                'NI'  => 'Needs Improvement',
            ];
            $scoreDivisors = [1031 => 1000, 1025 => 10, 1033 => 10];

            $fitnessTest->map(function ($item) use ($baseIconUrl, $studentAge, $studentGender, $cwsnByType, $zoneLabels, $scoreDivisors) {
                $iconName = trim((string) ($item->icons ?? ''));
                $item->icons = $iconName !== '' ? $baseIconUrl . $iconName : null;

                $rawScore = $item->Score;
                $rawRightScore = $item->RightScore;
                $healthyZone = $this->getHealthyZone($item, $studentAge, $studentGender);

                $formatStatusOrValue = function ($val, $unit) {
                    if ($val === null || $val === '') {
                        return null;
                    }
                    if (strtolower((string) $unit) === 'status') {
                        return (string) $val === '1' ? 'Pass' : ((string) $val === '0' ? 'Fail' : (string) $val);
                    }
                    return $this->formatValue($val, $unit);
                };

                if ((int) $item->TestTypeID === 32 && in_array((int) $rawScore, [1000, 1001, 1002], true)) {
                    $item->Score = (int) $rawScore === 1000 ? 'Time exceeded 13 min' : 'Not calculated';
                } elseif ((int) $item->TestCategoryID === 39) {
                    $leftFormatted = $formatStatusOrValue($item->LeftScore, $item->ScoreUnit);
                    $rightFormatted = $formatStatusOrValue($rawRightScore, $item->ScoreUnit);
                    $parts = [];
                    if ($leftFormatted !== null) {
                        $parts[] = 'Left: ' . $leftFormatted;
                    }
                    if ($rightFormatted !== null) {
                        $parts[] = 'Right: ' . $rightFormatted;
                    }
                    $item->Score = !empty($parts)
                        ? implode(' | ', $parts)
                        : $formatStatusOrValue($rawScore, $item->ScoreUnit);
                } else {
                    $item->Score = $formatStatusOrValue($rawScore, $item->ScoreUnit);
                }

                $computedZone = $item->level;
                if (!$computedZone || $computedZone === 'N.A.') {
                    $numericEval = $rawScore ?? $rawRightScore ?? null;
                    if ($numericEval !== null && isset($scoreDivisors[$item->TestTypeMasterID])) {
                        $numericEval /= $scoreDivisors[$item->TestTypeMasterID];
                    }
                    $benchRow = $cwsnByType->get($item->TestTypeMasterID);
                    if ($numericEval !== null && $benchRow) {
                        $computedZone = $this->classifyCwsnFitnessOutcome($numericEval, $benchRow);
                    }
                }

                $zoneUpper = strtoupper(trim((string) $computedZone));
                $item->level = $computedZone ?: null;
                $item->levelOutcome = $computedZone ? ($zoneLabels[$zoneUpper] ?? $computedZone) : 'N.A.';
                $item->recommendation = $healthyZone['outcomes'] ?? 'No recommendation available';

                $hasAfz = !empty($healthyZone['afz']);
                $hasHfz = !empty($healthyZone['hfz']);

                if ($zoneUpper === 'HFZ' || $zoneUpper === 'HEALTHY FITNESS ZONE') {
                    $item->nextGoal = [
                        'next_level'   => 'HFZ',
                        'next_outcome' => 'Healthy Fitness Zone',
                        'next_score'   => 'Already Reached Maximum',
                    ];
                } elseif ($zoneUpper === 'AFZ' || $zoneUpper === 'ACCEPTABLE ZONE') {
                    $item->nextGoal = $hasHfz ? [
                        'next_level'   => 'HFZ',
                        'next_outcome' => 'Healthy Fitness Zone',
                        'next_score'   => (string) $healthyZone['hfz'],
                    ] : [
                        'next_level'   => 'AFZ',
                        'next_outcome' => 'Acceptable Zone',
                        'next_score'   => 'Already Reached Maximum',
                    ];
                } elseif ($hasAfz) {
                    $item->nextGoal = [
                        'next_level'   => 'AFZ',
                        'next_outcome' => 'Acceptable Zone',
                        'next_score'   => (string) $healthyZone['afz'],
                    ];
                } elseif ($hasHfz) {
                    $item->nextGoal = [
                        'next_level'   => 'HFZ',
                        'next_outcome' => 'Healthy Fitness Zone',
                        'next_score'   => (string) $healthyZone['hfz'],
                    ];
                } else {
                    $item->nextGoal = null;
                }

                if ($hasHfz) {
                    $item->ultimateGoal = [
                        'ultimate_level' => 'HFZ',
                        'ultimate_goal'  => 'Healthy Fitness Zone',
                        'ultimate_score' => (string) $healthyZone['hfz'],
                    ];
                } elseif ($hasAfz) {
                    $item->ultimateGoal = [
                        'ultimate_level' => 'AFZ',
                        'ultimate_goal'  => 'Acceptable Zone',
                        'ultimate_score' => (string) $healthyZone['hfz'] ?? (string) $healthyZone['afz'],
                    ];
                } else {
                    $item->ultimateGoal = null;
                }

                return $item;
            });
        } else {
            $levelLabels = [
                'L0' => 'Inadequate',
                'L1' => 'Work Harder',
                'L2' => 'Must Improve',
                'L3' => 'Can do Better',
                'L4' => 'Good',
                'L5' => 'Very Good',
                'L6' => 'Athletic',
                'L7' => 'Sports Fit',
                'L8' => 'Beyond L7',
            ];

            $categories_id2 = !in_array($classId, [4, 5, 6, 7, 8, 9, 10, 11, 12], true)
                ? [6, 2]
                : [3, 10, 12, 11, 8, 9, 5, 4, 15];

            $getFitnessBenchmark = $this->getBenchmark($studentAge, $studentGender, $categories_id2)->keyBy('skill_name');

            $recommendations = DB::table('fitnessRecommandation')
                ->select('skill_reports_id', 'level', 'recommendations')
                ->get()
                ->groupBy(function ($item) {
                    return $item->skill_reports_id . '_' . $item->level;
                });

            $fitnessTest->map(function ($item) use ($baseIconUrl, $levelLabels, $getFitnessBenchmark, $recommendations) {
                $iconName = trim((string) ($item->icons ?? ''));
                $item->icons = $iconName !== '' ? $baseIconUrl . $iconName : null;

                $normalizedScore = $this->formatValue($item->Score, $item->ScoreUnit);
                $item->Score = $normalizedScore ?? null;

                $currentLevelKey = $item->level;
                $num = (int) str_replace('L', '', (string) $currentLevelKey);
                $nextLevelKey = 'L' . ($num + 1);

                $item->levelOutcome = $levelLabels[$currentLevelKey] ?? 'Unknown';

                $item->nextGoal = isset($levelLabels[$nextLevelKey]) ? [
                    'next_level'   => $nextLevelKey,
                    'next_outcome' => $levelLabels[$nextLevelKey],
                    'next_score'   => '',
                ] : null;

                $key = $item->TestTypeID . '_' . $currentLevelKey;
                $item->recommendation = $recommendations[$key][0]->recommendations ?? 'No recommendation available';

                $skillBenchmark = $getFitnessBenchmark->get($item->skill_name);

                if ($skillBenchmark && isset($skillBenchmark->ranges)) {
                    $ranges = $skillBenchmark->ranges;

                    if ($item->nextGoal) {
                        $item->nextGoal['next_score'] = $ranges[$nextLevelKey] ?? 'Already Reached Maximum';
                    }

                    $item->ultimateGoal = [
                        'ultimate_level' => 'L7',
                        'ultimate_goal'  => $levelLabels['L7'],
                        'ultimate_score' => $ranges['L7'] ?? 'N.A.',
                    ];
                } else {
                    if ($item->nextGoal) {
                        $item->nextGoal['next_score'] = 'N.A.';
                    }
                    $item->ultimateGoal = [
                        'ultimate_level' => 'L7',
                        'ultimate_goal'  => $levelLabels['L7'],
                        'ultimate_score' => 'N.A.',
                    ];
                }

                return $item;
            });
        }

        $appBaseUrl = rtrim((string) config('app.url'), '/');
        $bmiReport = [
            'latest'        => $bmiRecord,
            'bmi_benchmark' => $getBmiBenchmark,
            'bmiSuggestion' => $bmiSuggestionMessage,
            'bmi_icons'     => [
                'height' => $appBaseUrl . '/assets/imgs/height-icon.jpg',
                'weight' => $appBaseUrl . '/assets/imgs/weight-icon.png',
            ],
        ];

        return $this->buildDashboardResponse(
            true,
            $selectedTermId,
            $studentData,
            $studentAge,
            $terms,
            null,
            200,
            false,
            $bmiReport,
            $fmsTestData,
            $fitnessTest,
            $getFitnessBenchmark,
            $hasFms,
            $isCwsn
        );
    }

    private function fetchDashboardStudent(int $studentId): ?object
    {
        return DB::table('students')
            ->join('schools', 'schools.id', '=', 'students.school_id')
            ->leftJoin('custom_classes', 'students.custom_class_id', '=', 'custom_classes.id')
            ->leftJoin('class', 'custom_classes.class_id', '=', 'class.id')
            ->select(
                'schools.school_name as school_name',
                'schools.id as school_id',
                'students.student_name',
                'students.class_id',
                'students.custom_class_id',
                'students.gender',
                'students.dob',
                'students.profile_picture',
                'custom_classes.section',
                'students.rollno',
                'students.is_pwd',
            )
            ->whereIn('students.status', ['active', 'promoted'])
            ->where('students.id', $studentId)
            ->first();
    }

        private function buildDashboardResponse(
        bool $status,
        ?int $selectedTermId,
        ?object $studentData,
        int $studentAge,
        $terms,
        ?string $message = null,
        int $httpStatus = 200,
        bool $notInSession = false,
        ?array $bmiReport = null,
        $fmsTests = null,
        $fitnessTests = null,
        $getFitnessBenchmark = null,
        bool $hasFms = false,
        bool $isCwsn = false
    ) {
        $appBaseUrl = rtrim((string) config('app.url'), '/');

        return response()->json([
            'status'           => $status,
            'not_in_session'   => $notInSession,
            'message'          => $message,
            'selected_term_id' => $selectedTermId,
            'data'             => [
                'student_profile' => $studentData,
                'age'             => $studentAge,
                'has_fms'         => $hasFms,
                'is_cwsn'         => $isCwsn,
                'bmi_report'      => $bmiReport ?? [
                    'latest'        => null,
                    'bmi_benchmark' => [],
                    'bmiSuggestion' => null,
                    'bmi_icons'     => [
                        'height' => $appBaseUrl . '/assets/imgs/height-icon.jpg',
                        'weight' => $appBaseUrl . '/assets/imgs/weight-icon.png',
                    ],
                ],
                'fms_tests'           => $fmsTests ?? [],
                'fitness_tests'       => $fitnessTests ?? [],
                'academic_terms'      => $terms,
                'selectedTermId'      => $selectedTermId,
                'getFitnessBenchmark' => $getFitnessBenchmark ?? [],
            ],
        ], $httpStatus);
    }



    // public function dailyReport(Request $request) { 

    //     $termId = $request->query('term_id');
    //     $UserData = Auth::guard('student-api')->user();
    //     if (!$UserData) {
    //         return redirect()->route('login');
    //     }

    //     $school_id = $UserData->school_id;
    //     $SessionAndTerm = TermMaster::where('school_id', $school_id)
    //         ->where('is_active', 1)
    //         ->select('id', 'term_name', 'academic_year')
    //         ->get();

    //     $userId = $UserData->id;
    //     $selectedItem = [
    //         'id','academic_year', 'dob','gender','rollno','school_id','student_name','class_id','section_id','custom_class_id',
    //     ];
        
    //     $UserData = DB::table('students')->select($selectedItem)->where('id', $userId)->first();
    //     if (!$UserData) {
    //         abort(404, 'Student record not found.');
    //     }

    //     $termId = $termId ?? TermMaster::where('school_id', $school_id)
    //                 ->where('is_active', 1)
    //                 ->whereDate('term_start_date', '<=', today())
    //                 ->whereDate('term_end_date', '>=', today())
    //                 ->value('id');

    //     if ($termId) {


    //         $userId = SwitchUser::switchuser($userId,  $termId);
    //         $UserData = DB::table('students')->select($selectedItem)->where('id', $userId)->first();

    //         $reportCardDetail = DB::select('CALL getStudentsReportTermWize(?, ?)', [$UserData->id, $termId]);

    //         $sections = [];
    //         foreach ($reportCardDetail as $data) {
    //             $categoryName = $data->name;
                
    //             if (!isset($sections[$categoryName])) {
    //                 $sections[$categoryName] = [
    //                     'title' => $categoryName,
    //                     'data' => []
    //                 ];
    //             }
    //             $imageUrl = '';
    //             if($data->image){
    //                 if (str_starts_with($data->image, 'https')) {
    //                    $imageUrl = $data->image;
    //                 }else{
    //                     $imageUrl = 'https://nep.goforfit.in/uploads/'.$data->image;
    //                 }
    //             }else{
    //                 $imageUrl = 'https://nep.goforfit.in/change-activities/default_activity_img.svg';
    //             }
                
    //             $sections[$categoryName]['data'][] = [
    //                 'id' => (string)$data->activity_id,
    //                 'date' => $data->date ? (new DateTime($data->date))->format('d-m-Y') : null,
    //                 'class_id' =>$UserData->class_id,
    //                 'period' => $data->period,
    //                 'title' => $data->activity,
    //                 'skillType' => $data->skillsport,
    //                 'technique' => $data->techniques,
    //                 'imageUrl' => $imageUrl,
    //                 'levelValue' => (int)$data->level,
    //                 'levelStatus' => $data->level_name,
    //                 'rating' => (int)$data->level 
    //             ];
    //         } 
    //     }

    //     $class = Helper::changeToRoman($UserData->custom_class_id);
        

    //     return response()->json([
    //         'studentProfile' => [
    //             'name' => $UserData->student_name, 
    //             'class_info' => $class ?? null,
    //             'rollno' => $UserData->rollno,
    //         ],
    //         'terms' => $SessionAndTerm,
    //         'reportSections' => array_values($sections) 
    //     ]);
    // }

    public function dailyReport(Request $request) { 

        $termId = $request->query('term_id');
        $UserData = Auth::guard('student-api')->user();
        if (!$UserData) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $school_id = $UserData->school_id;
        $SessionAndTerm = TermMaster::where('school_id', $school_id)
            ->where('is_active', 1)
            ->select('id', 'term_name', 'academic_year')
            ->get();

        $userId = $UserData->id;
        $selectedItem = [
            'id','academic_year', 'dob','gender','rollno','school_id','student_name','class_id','section_id','custom_class_id',
        ];
        
        $UserData = DB::table('students')->select($selectedItem)->where('id', $userId)->first();
        if (!$UserData) {
            return response()->json([
                'status' => false,
                'message' => 'Student record not found.',
            ], 404);
        }

        $termId = $termId ?? TermMaster::where('school_id', $school_id)
                    ->where('is_active', 1)
                    ->whereDate('term_start_date', '<=', today())
                    ->whereDate('term_end_date', '>=', today())
                    ->value('id');

        $defaultClass = !empty($UserData->custom_class_id)
            ? Helper::changeToRoman($UserData->custom_class_id)
            : null;

        if (!$termId) {
            return response()->json([
                'status' => true,
                'studentProfile' => [
                    'name' => $UserData->student_name,
                    'class_info' => $defaultClass ?? null,
                    'rollno' => $UserData->rollno ?? 'N/A',
                ],
                'terms' => $SessionAndTerm,
                'selectedTermId' => null,
                'reportSections' => [],
                'message' => 'Daily tracker data not available for the selected term.',
            ]);
        }

        $termExists = TermMaster::where('school_id', $school_id)
            ->where('id', $termId)
            ->exists();

        if (!$termExists) {
            return response()->json([
                'status' => false,
                'studentProfile' => [
                    'name' => $UserData->student_name,
                    'class_info' => $defaultClass ?? null,
                    'rollno' => $UserData->rollno ?? 'N/A',
                ],
                'terms' => $SessionAndTerm,
                'selectedTermId' => (int) $termId,
                'reportSections' => [],
                'message' => 'Selected term not found.',
            ], 404);
        }

        $switchedUserId = SwitchUser::switchuser($userId, $termId);
        $SwitchedUserData = $switchedUserId
            ? DB::table('students')->select($selectedItem)->where('id', $switchedUserId)->first()
            : null;

        if (!$SwitchedUserData) {
            return response()->json([
                'status' => true,
                'studentProfile' => [
                    'name' => $UserData->student_name,
                    'class_info' => null,
                    'rollno' => 'N/A',
                ],
                'terms' => $SessionAndTerm,
                'selectedTermId' => (int) $termId,
                'reportSections' => [],
                'message' => 'This student is not present in this session, so data is not available.',
            ]);
        }

        $class = !empty($SwitchedUserData->custom_class_id)
            ? Helper::changeToRoman($SwitchedUserData->custom_class_id)
            : null;

        $reportCardDetail = DB::select('CALL getStudentsReportTermWize(?, ?)', [$SwitchedUserData->id, $termId]);

        $sections = [];
        foreach ($reportCardDetail as $data) {
            $categoryName = $data->name;
            
            if (!isset($sections[$categoryName])) {
                $sections[$categoryName] = [
                    'title' => $categoryName,
                    'data' => []
                ];
            }
            $imageUrl = '';
            if($data->image){
                if (str_starts_with($data->image, 'https')) {
                   $imageUrl = $data->image;
                }else{
                    $imageUrl =     rtrim((string) config('app.url'), '/') . '/uploads/'.$data->image;
                }
            }else{
                $imageUrl = rtrim((string) config('app.url'), '/') . '/change-activities/default_activity_img.svg';
            }
            
            $sections[$categoryName]['data'][] = [
                'id' => (string)$data->activity_id,
                'date' => $data->date ? (new DateTime($data->date))->format('d-m-Y') : null,
                'class_id' => $SwitchedUserData->class_id,
                'period' => $data->period,
                'title' => $data->activity,
                'skillType' => $data->skillsport,
                'technique' => $data->techniques,
                'imageUrl' => $imageUrl,
                'levelValue' => (int)$data->level,
                'levelStatus' => $data->level_name,
                'rating' => (int)$data->level 
            ];
        }

        if (empty($sections)) {
            return response()->json([
                'status' => true,
                'studentProfile' => [
                    'name' => $SwitchedUserData->student_name,
                    'class_info' => $class ?? null,
                    'rollno' => $SwitchedUserData->rollno,
                ],
                'terms' => $SessionAndTerm,
                'selectedTermId' => (int) $termId,
                'reportSections' => [],
                'message' => 'Daily tracker data not available for the selected term.',
            ]);
        }

        return response()->json([
            'status' => true,
            'studentProfile' => [
                'name' => $SwitchedUserData->student_name, 
                'class_info' => $class ?? null,
                'rollno' => $SwitchedUserData->rollno,
            ],
            'terms' => $SessionAndTerm,
            'selectedTermId' => (int) $termId,
            'reportSections' => array_values($sections) 
        ]);
    }

    public function SkillReports(Request $request) {

        $UserData = Auth::guard('student-api')->user();
        if(!$UserData){
            return redirect()->route('login');
        }    

        $schoolId = $UserData->school_id;

        $SessionAndTerm = TermMaster::where('school_id', $schoolId)
        ->where('is_active',1)
        ->select('id', 'term_name', 'academic_year')
        ->get();


        $userId = $UserData->id;
        $selectedItem = [
            'id','academic_year', 'dob','gender','rollno','school_id','student_name','class_id','section_id','custom_class_id',
        ];
        
        $UserData = DB::table('students')->select($selectedItem)->where('id', $userId)->first();
        if (!$UserData) {
            return response()->json([
                'success' => false,
                'message' => 'Student record not found.',
                //'error'   => $e->getMessage()
            ]);
        }


        $termId = $request->query('term_id') ?? TermMaster::where('school_id', $schoolId) 
        ->where('is_active', 1)
        ->whereDate('term_start_date', '<=', today())
        ->whereDate('term_end_date', '>=', today())
        ->value('id');

        if (!$termId) {
            return response()->json([
                'success' => false,
                'message' => 'Skill report data not available for the selected term.'
                ]);
        }
                
        $switchedUserId = SwitchUser::switchuser($userId, $termId);
        $SwitchedUserData = $switchedUserId
        ? DB::table('students')->select($selectedItem)->where('id', $switchedUserId)->first()
        : null;
                
        // $class = Helper::changeToRoman($SwitchedUserData->custom_class_id);
        
        $class = !empty($SwitchedUserData->custom_class_id)
        ? Helper::changeToRoman($SwitchedUserData->custom_class_id)
        : null;
        
        if (!$SwitchedUserData) {
            return response()->json([
                'status' => true,
                'studentProfile' => [
                    'name' => $UserData->student_name,
                    'class' => $class ?? null,
                    'section' => $UserData->section_id ?? null,
                    'rollno' => $SwitchedUserData->rollno ?? 'N/A'
                ],
                'availableTerms' => $SessionAndTerm,
                'selectedTermId' => (int) $termId,
                'reportSections' => [],
                'message' => 'This student is not present in this session, so data is not available.'
            ]);
        }

        // $userId = SwitchUser::switchuser($userId,  $termId);

        // $UserData = DB::table('students')->select($selectedItem)->where('id', $userId)->first();

        $reportCardDetail = DB::select('CALL getStudentsReportTermWize(?, ?)', [$SwitchedUserData->id, $termId]);

        $sections = [];
            
        if (empty($reportCardDetail)) {
            return response()->json([
                'status' => true,
                'studentProfile' => [
                    'name' => $SwitchedUserData->student_name,
                    'class' => $class ?? null,
                    'section' => $SwitchedUserData->section_id ?? null,
                    'rollno' => $SwitchedUserData->rollno
                ],
                'availableTerms' => $SessionAndTerm,
                'selectedTermId' => (int) $termId,
                'reportSections' => [],
                'message' => 'Skill report data not available for the selected term.'
            ]);
        }

        foreach ($reportCardDetail as $data) {
            $category = $data->skillsport;
            if (!isset($sections[$category])) {
                $sections[$category] = [
                    'title' => $category,
                    'data' => []
                ];
            }
            
            $sections[$category]['data'][] = [
                'technique' => $data->techniques,
                'activity' => $data->activity,
                'level' => (int)$data->level,
                'level_name' => $data->level_name
            ];
        }

        return response()->json([
            'status' => true,
            'studentProfile' => [
                'name' => $SwitchedUserData->student_name, 
                'class' => $class ?? null,
                'section' => $SwitchedUserData->section ?? null,
                'rollno' => $SwitchedUserData->rollno, 
            ],
            'availableTerms' => $SessionAndTerm,
            'selectedTermId' => $termId,
            'reportSections' => array_values($sections) // Reset keys for JSON array
        ]);
    }

    public function updateProfile(Request $request) {

        $student = Auth::guard('student-api')->user();
        $validator = Validator::make($request->all(), [
            'name'         => 'required|string|min:2|max:255',
            'email'        => ['required', 'email:rfc,dns', Rule::unique('students', 'email_id')->ignore($student->id)],
            'mobile'       => 'required|digits:10',
            'apaarId'      => 'required|digits:12',
            'gender'       => 'required|in:Male,Female,Other',
            'dateOfBirth'  => 'required|date',
            'domicile'     => 'required|string|max:100',
            'hobbies'      => 'nullable|string|max:500',
            'profileImage' => 'nullable|image|mimes:jpeg,png,jpg|max:3048',
        ], [
            'profileImage.max' => 'Profile image must be smaller than 2MB.',
            'email.unique'     => 'This email ID is already registered.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors()
            ], 422);
        }

        $validated = $validator->validated();

        DB::beginTransaction();

        try {
          
            if ($request->hasFile('profileImage')) {

                // Optional: delete old image
                // if ($student->profile_picture && file_exists(public_path($student->profile_picture))) {
                //     unlink(public_path($student->profile_picture));
                // }

                $imagePath = Helper::resizeAndSaveImage(
                    $request->file('profileImage'),
                    100,
                    'profilePictures/student',
                    $student->id
                );

                $student->profile_picture = $imagePath;
            }
         
            $student->student_name = $validated['name'];
            $student->email_id     = $validated['email'];
            $student->mobile       = $validated['mobile'];
            $student->apaarId      = $validated['apaarId'];
            $student->gender       = $validated['gender'];
            $student->dob          = $validated['dateOfBirth'];
            $student->domicile     = $validated['domicile'];
            $student->hobbies      = $validated['hobbies'] ?? null;

            $student->save();
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Profile updated successfully',
                'data' => [
                    'id'            => $student->id,
                    'name'          => $student->student_name,
                    'email'         => $student->email_id,
                    'mobile'        => $student->mobile,
                    'apaarId'       => $student->apaarId,
                    'gender'        => $student->gender,
                    'dateOfBirth'   => $student->dob,
                    'domicile'      => $student->domicile,
                    'hobbies'       => $student->hobbies,
                    'profileImage'  => $student->profile_picture ?? null,
                ]
            ]);

        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Something went wrong',
                //'error'   => $e->getMessage()
            ], 500);
        }
    }

}