<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

use App\Models\School; 
use App\Models\Teacher;
use App\Models\Sstudent;
use App\Models\User;
use DB;
use App\Traits\ReportHelperTrait;
use App\Models\TermMaster;

class DashboardController extends Controller
{
    use ReportHelperTrait;

    public function __construct()
    {
        $this->middleware('auth');
        
    }

    static public function healthIndicator(){
        
    } 

    public function dashboard(Request $request) {

        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = $userinfo = auth()->user();

        $userId = $user->id;
        $roleId = $user->role_id;
        $title = 'Dashboard';
        
        if(Auth::user()->role_id == 3){
            if(Session::get('SelectSchoolId')){ 
                $schoolId = Session::get('SelectSchoolId'); 
            }else{
                $schoolId = DB::table('school_trainers')->where('trainer_id',$userId)->where('status', 1)->value('school_id');
            }
        }else{
            $schoolId = DB::table('school_reference')->where('school_user_id',$userId)->where('status', 1)->value('school_id');
        }
        
        $SchoolTrainers = DB::table('school_trainers')
            ->join('schools', 'schools.id', '=', 'school_trainers.school_id')
            ->select('schools.id', 'schools.school_name', 'schools.logo')
            ->where('school_trainers.trainer_id', $userId)
            ->where('school_trainers.status', 1)
            ->get();
        
        $hasSchools = $SchoolTrainers->isNotEmpty();

        
        $SchoolName = 'Select School';
        $dashboardModules = collect();

        // Role-based dashboard logic

        switch ($roleId) {
            case 2: // School Role
                $schoolRef = DB::table('school_reference')->where('school_user_id', $userId)->first();
                
                $schoolDetails = null;
                if ($schoolRef) {
                    $schoolDetails = DB::table('schools')->select('school_name', 'logo', 'school_code')->where('id', $schoolRef->school_id)->first();
                }

                if ($schoolRef && $schoolRef->status == 1) {
                    $allowedModules = json_decode($user->usermeta->module_access ?? '[]', true);
                    $dashboardModules = DB::table('dashboard_modules')
                        ->whereIn('route_name', $allowedModules)
                        ->whereIn('role_id', [0,4])
                        ->where('status', 1)
                        ->orderBy('order_no', 'asc')
                        ->get();
                }

                return view('fill-darts.dashboard', compact(
                    'title', 'SchoolTrainers', 'schoolDetails', 'hasSchools', 'dashboardModules','user'
                ));
                break;

            case 3:
                
                if($hasSchools && $SchoolTrainers->count() == 1) {           //Automatically select if belong to single school.
                    Session::put('SelectSchoolId', $SchoolTrainers->pluck('id')->first());
                }

                $select_school_id = $request->input('select_school_id');
                if($hasSchools &&  !empty($select_school_id)) {             // User selected a school from modal
                    Session::put('SelectSchoolId', $select_school_id);  
                }

                $schoolId = Session::get('SelectSchoolId');
                if(!$schoolId) {
                   return view('fill-darts.dashboard', compact('title','SchoolTrainers','SchoolName', 'hasSchools'));
                }

                break;

            default:
                
                break;
        }


        if($schoolId){
            $SchoolName = DB::table('schools')->select('school_name', 'logo')->where('id', $schoolId)->first();
        }
            
        // Access check for role 4
        if ($roleId != 4 && $roleId != 3) {
            return view('fill-darts.dashboard', compact('title','SchoolTrainers','SchoolName', 'hasSchools','user'));
        }


        $baseQuery = DB::table('schools_assessment as s')->where('s.school_id', $schoolId);       
        $regTrainers = DB::table('users')->where('role_id', 3)->count('id');

        $totals = (clone $baseQuery)
            ->selectRaw('
                COALESCE(SUM(s.registered_students),0) as total_students,
                COALESCE(SUM(s.completed),0) as total_completed,
                COALESCE(SUM(s.ongoing),0) as total_ongoing,
                COALESCE(SUM(s.yet_to_start),0) as total_yet_to_start
            ')
            ->first();
                
        $studentsCount = DB::table('students')->where('school_id', $schoolId)->where('status', 'active')->count();
                
        $currentTermId = $this->getTermId($schoolId);   
        $termIds = $this->getCurrentAndPreviousTermIds($schoolId, (int) $currentTermId);
        $terms = TermMaster::whereIn('id', $termIds)->get();
                
        if($request->has('term_id')){
            $selectedTerm = $request->term_id;
            $isValidTerm = TermMaster::where('id', $selectedTerm)
            ->where('school_id', $schoolId)
            ->exists();
            
            if ($isValidTerm) {
                $termIds = $this->getCurrentAndPreviousTermIds($schoolId, (int) $selectedTerm);
            } else {
                $selectedTerm = $currentTermId;
            }
        }else{
            $selectedTerm = $currentTermId;         
        }


                
        // echo"<pre>";print_r($termIds);exit();
        
        $bmiData = DB::table('SeniorTestResults')
            ->join('students','students.id', '=', 'SeniorTestResults.StudentID')
            ->select('LEVEL', DB::raw('COUNT(StudentID) AS Total_Student'),'SeniorTestResults.TermId')
            ->whereIn('SeniorTestResults.TermId', $termIds)
            ->where('SeniorTestResults.SchoolID', $schoolId)
            ->whereIn('LEVEL', ['UW', 'N', 'OW', 'OB'])
            ->groupBy('LEVEL', 'TermId')
            ->orderByRaw("FIELD(LEVEL, 'UW', 'N', 'OW', 'OB')")
            ->get();

        $levels = ['UW', 'N', 'OW', 'OB'];

        $mapped = $bmiData->keyBy(function ($item) {
            return $item->LEVEL . '_' . $item->TermId;
        });

        $healthData = [
            'labels' => $levels
        ];

        foreach ($termIds as $termId) {
            $healthData["term_$termId"] = [];

            foreach ($levels as $level) {
                $key = $level . '_' . $termId;
                $healthData["term_$termId"][] = isset($mapped[$key]) 
                    ? $mapped[$key]->Total_Student 
                    : 0;
            }
        }
            
        // echo"<pre>";print_r($termIds);exit();

        $data = DB::table('SeniorTestResults as str')
            ->join('skill_reports as sr', 'sr.id', '=', 'str.TestTypeID')
            ->join('students', 'students.id', '=', 'str.StudentID')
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
            ->orderByRaw("CAST(SUBSTRING(str.level, 2) AS UNSIGNED)")
            ->get();

            

        $skills = [];
        $levels = [];
        $termsList = [];
        $matrix = [];

        foreach ($data as $row) {
            $skills[$row->skill_name] = true;
            $levels[$row->level] = true;
            $termsList[$row->TermId] = true;

            $matrix[$row->TermId][$row->skill_name][$row->level] = (int)$row->total;
        }

        $categories = array_keys($skills);

        $levelNames = array_keys($levels);
        usort($levelNames, function ($a, $b) {
            return (int) substr($a, 1) <=> (int) substr($b, 1);
        });

        $levelColors = [
            'L1'=>'#fe4a5d','L2'=>'#ffaa62','L3'=>'#ffd26e',
            'L4'=>'#74c4d6','L5'=>'#a3d55f','L6'=>'#6bc04b','L7'=>'#00953b'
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
                    'color' => $levelColors[$level] ?? '#000000'
                ];
            }
        }

        // echo"<pre>";print_r($categories);exit();
        $totalStudents = $totals->total_students;
        $totalCompleted = $totals->total_completed;
        $totalOngoing = $totals->total_ongoing;
        $totalYetToStart = $totals->total_yet_to_start;
                
        return view('school.new-dashboard', compact(
            'title','SchoolTrainers', 'SchoolName', 'hasSchools', 'user', 'totalStudents', 'totalCompleted', 'totalOngoing',
            'totalYetToStart', 'healthData', 'categories', 'levelNames', 'levelColors', 'chartSeries', 'matrix',
            'terms', 'selectedTerm','userinfo'
        ));

    }


    public function dashboard_bk()  
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $userinfo = Auth::user();

        // 1. Top Stat Boxes Counters
        $regSchools = School::count();
        $regTrainers = User::where('role_id', 3)->count(); 
       
        $schoolCompleted = School::where('status', 1)->count();
        $schoolPending = School::where('status', 0)->count();$schoolProgress = 0; // If you add an in-progress flag later

        // 3. Student Status Distribution (Active vs Transferred/Other from students table)[cite: 11]
        $studentTested = Sstudent::where('status', 'active')->count();$studentNotTested = Sstudent::where('status', '!=', 'active')->count();
        // 4. Top 5 Schools by Student Count (Bar Chart)
        $topSchools = School::withCount('students') // Ensure relationship 'students' exists on School model
                            ->orderBy('students_count', 'desc')
                            ->take(5)
                            ->get();
        
        $topSchoolNames =$topSchools->pluck('school_name')->toArray();
        $topSchoolScores =$topSchools->pluck('students_count')->toArray();

        // 5. Dropdown Categories for Fitness Indicator (e.g., based on gender or status breakdown)
        $categories = ['Male Students', 'Female Students'];

        return view('school.new-dashboard', compact(
            'userinfo',
            'regSchools',
            'regTrainers',
            'totalStudents',
            'schoolCompleted',
            'schoolPending',
            'schoolProgress',
            'studentTested',
            'studentNotTested',
            'topSchoolNames',
            'topSchoolScores',
            'categories'
        ));
    }

}
