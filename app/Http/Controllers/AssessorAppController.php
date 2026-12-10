<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Sclass;
use App\Models\Teachingthrough;
use App\Models\Skill;
use App\Models\Sport;
use App\Models\Technique;
use App\Models\School;
use App\Models\Activity;
use App\Models\Report;
use DB;
use Response;
use Validator;
use Redirect;
use paginate;
use Session;
use PDF;
use ZipArchive;
use Dompdf\Dompdf;
use App\Models\TermMaster;
use App\Services\DataTableListService;
use App\Exports\TestScoreTemplete;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ExportTestImproperData;
use App\Rules\ExcelTestHeaderValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use App\Imports\ImportFMSTestData;
use App\Imports\ImportFitnessTestData;
use App\Models\TestImportLog;
use Illuminate\Support\Facades\Storage;
use App\Models\Sstudent;
use App\Models\SkillReportSkillTypeTermTypeMapping;
use App\Models\SeniorTestResult;
use Carbon\Carbon;
use Auth;
use App\Traits\ReportHelperTrait;
use Illuminate\Support\Facades\Crypt;
use App\Traits\UpdateFitnessTestResults;
use App\Models\RpwdCategory;


class AssessorAppController extends Controller
{
    use ReportHelperTrait, UpdateFitnessTestResults;

    public function __construct() {

	    $this->middleware(function ($request, $next) {        
	        if (auth()->user()->role_id != 3) {
	            abort(403, 'Unauthorized access.');
	        }

	        return $next($request);
	    })->except(['ViewFitnessReport','uploadTestData','testScoreSample','downloadTestTemplete','importTestData','downloadTestUploadedFile','downloadTestErrorFile']);
	}
	
	
	/**
	 * Fitness Assessment Dashbaord.
	 * */
	public function alltests(Request $request) 
	{
		
		#$junior = array(10, 11, 12,2, 6, 3);
		$junior = array(10, 11, 12);
		$junior1 = array(2, 6, 3);

		$userId = Auth::user()->id;
		
		if(!$userId){
			return redirect()->route('login');
		}

		if(Auth::user()->id == 995){
			$senior = array(8, 9, 5, 4, 15, 3, 37); //on development stage
		}else{
			$senior = array(8, 9, 5, 4, 15, 3);
		}
		$cbseTests = array(6, 7, 1, 2, 9);
	
		$juniorData = DB::table('TestCategoryMaster')->whereIn('TestCategoryID',$junior)->orderByRaw('FIELD(TestCategoryID, ' . implode(',', $junior) . ')')->get();
		
		$juniorData1 = DB::table('TestCategoryMaster')->whereIn('TestCategoryID',$junior1)->orderByRaw('FIELD(TestCategoryID, ' . implode(',', $junior1) . ')')->get();
		
		$seniorData = DB::table('TestCategoryMaster')->whereIn('TestCategoryID',$senior)->orderByRaw('FIELD(TestCategoryID, ' . implode(',', $senior) . ')')->get();

		$cbseData = DB::table('TestCategoryMaster')->whereIn('TestCategoryID',$cbseTests)->orderByRaw('FIELD(TestCategoryID, ' . implode(',', $cbseTests) . ')')->get();



		$cwsncatid = [3, 23, 39 ,40];
		$cwsnCategory = DB::table('TestCategoryMaster')->whereIn('TestCategoryID',$cwsncatid)
		->orderBy('DisplayOrder')->get();
		
		$title = 'TAKE FITNESS ASSESSMENT';

		$userAgent = $request->header('User-Agent');


		if(Session::get('SelectSchoolId')){	
			$SchoolId = Session::get('SelectSchoolId');			
		}else{			
			$SchoolTrainers = DB::table('school_trainers')
			->join('schools','schools.id','=','school_trainers.school_id')
			->select('schools.school_name','schools.id','schools.logo')
			->where('school_trainers.trainer_id',$userId)->where('school_trainers.status', 1)->get();
			$SchoolId = $SchoolTrainers[0]->id;		  	
		}

		$selectedTerm = $this->getTermId($SchoolId);
		$TermMasterId = TermMaster::where('school_id', $SchoolId)
            ->where('is_active', 1)
            ->whereDate('term_start_date', '<=', today())
            ->whereDate('term_end_date', '>=', today())
            ->value('id');

		$TermIds = $this->getCurrentAndPreviousTermIds($SchoolId, (int) $TermMasterId);
		
		$terms = TermMaster::whereIn('id', $TermIds)->get();



		$isPureChrome =
		(
			(str_contains($userAgent, 'Chrome') && 
			!str_contains($userAgent, 'Edg') &&
			!str_contains($userAgent, 'OPR') &&
			!str_contains($userAgent, 'SamsungBrowser'))
			||
			str_contains($userAgent, 'CriOS')
		);

		$isUnsupportedBrowser =
			str_contains($userAgent, 'Edg') || 
			str_contains($userAgent, 'OPR') ||
			str_contains($userAgent, 'Opera Mobi') ||
			str_contains($userAgent, 'Opera Mini') ||
			str_contains($userAgent, 'Safari') ||
			str_contains($userAgent, 'Ulaa') ||
			str_contains($userAgent, 'Firefox') ||
			str_contains($userAgent, 'SamsungBrowser') ||
			(
				str_contains($userAgent, 'Android') &&
				str_contains($userAgent, 'Version/') &&
				str_contains($userAgent, 'Safari') &&
				!str_contains($userAgent, 'Chrome')
			);


		if (!$isPureChrome && $isUnsupportedBrowser){
			return view('assessor.alltests', compact('title', 'juniorData', 'cbseData', 'juniorData1', 'seniorData', 'terms', 'selectedTerm','cwsnCategory'))->with('warning', 'Some features may not work properly!');
		}

		
		return view('assessor.alltests', compact('title', 'juniorData', 'cbseData', 'juniorData1', 'seniorData', 'terms', 'selectedTerm','cwsnCategory'));
	
	}
	
    public function locomotorSkills($TestcategoryId, $reportId, $SeniorBMI = false) {
		
		
		$CategoryName = DB::table('TestCategoryMaster')->where('TestCategoryID',$TestcategoryId)->value('TestCategoryName');
			
		$testType = DB::table('TestTypeMaster')->where('TestCategoryID',$TestcategoryId)->where('TestsApplicable', 1)->get();
		#$testType = DB::table('TestTypeMaster')->where('TestCategoryID',$TestcategoryId)->get();

		$title = $CategoryName ?? 'Test';

		
		
		$testTypeIds = $testType->pluck('TestTypeID');

		$videos = DB::table('fitness_test_videos')
			->whereIn('testType_id', $testTypeIds)
			->get();

		return view('assessor.locomotorSkills', compact('title','testType', 'TestcategoryId', 'SeniorBMI','videos','testTypeIds'));
	}
	
	
	public function PhysicalSkills($TestcategoryId, $SeniorBMI = false) 
	{
		
		
		$CategoryName = DB::table('TestCategoryMaster')->where('TestCategoryID',$TestcategoryId)->value('TestCategoryName');
		
		if($SeniorBMI){
			$testType = DB::table('TestTypeMaster')->where('TestCategoryID',$TestcategoryId)->whereNot('TestTypeId', 55)->where('TestsApplicable', 2)->where('IsActive', '1')->get();
		}else{
			$testType = DB::table('TestTypeMaster')->where('TestCategoryID',$TestcategoryId)->whereNot('TestTypeId', 1015)->where('TestsApplicable', 2)->where('IsActive', '1')->get();
		}

		$title = $CategoryName ?? 'Test';

		$testTypeIds = $testType->pluck('TestTypeID');

		$videos = DB::table('fitness_test_videos')
			->whereIn('testType_id', $testTypeIds)
			->get();

		// echo"<pre>";print_r($testType);exit();

		return view('assessor.locomotorSkills', compact('title','testType', 'TestcategoryId', 'SeniorBMI','videos'));		

	}


    public function FMSTypes($TestTypeId, $SeniorBMI = false) 
	{
		
	
		$skillReport = DB::table('skill_reports')->select('id','skill_name','TestTypeMasterID')->where('TestTypeMasterID',$TestTypeId)->first();
		
		$skillTypes = DB::table('skill_types')->where('skill_report_id',$skillReport->id)->where('status', 1)->get();
		
		$title             = $skillReport->skill_name;
		$skillReportId     = $skillReport->id;
		$TestTypeMasterID  = $TestTypeId;
		
		$userId  = \Auth::id();
		
	
		if(Session::get('SelectSchoolId')){	
			$SchoolId = Session::get('SelectSchoolId');			
		}else{			
			$SchoolTrainers = DB::table('school_trainers')
			->join('schools','schools.id','=','school_trainers.school_id')
			->select('schools.school_name','schools.id','schools.logo')
			->where('school_trainers.trainer_id',$userId)->where('school_trainers.status', 1)->get();
			$SchoolId = $SchoolTrainers[0]->id;		  	
		}
		

		$primaryClass_id = DB::table('class_fitness_tests')->where('test_type_id', $TestTypeId) ->where('is_active', 'active')
			->pluck('class_id')->toArray();

		$selectedClass = DB::table('custom_classes')
			->join('class','class.id','=','custom_classes.class_id')			
			->join('students','students.custom_class_id','=' ,'custom_classes.id')
			->select('custom_classes.id','custom_classes.class_id','custom_classes.section',

				DB::raw("CASE 
					WHEN custom_classes.nomenclature IS NOT NULL AND custom_classes.nomenclature <> '' 
					THEN custom_classes.nomenclature 
					ELSE class.name 
				END AS classname")

				// 'class.name AS classname'
			)
			->whereIn('class.id', $primaryClass_id)
			->where('custom_classes.school_id', $SchoolId)
			->where('students.status','active')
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
			->orderBy('custom_classes.class_id', 'ASC')
			->orderByRaw('TRIM(custom_classes.section) ASC')
			->get();



		$classes = DB::table('custom_classes')
		->join('class','class.id','=','custom_classes.class_id')
		->join('students','students.custom_class_id','=' ,'custom_classes.id')
		->select('custom_classes.id','custom_classes.class_id','custom_classes.section',

			DB::raw("CASE 
				WHEN custom_classes.nomenclature IS NOT NULL AND custom_classes.nomenclature <> '' 
				THEN custom_classes.nomenclature 
				ELSE class.name 
			END AS classname")

			// 'class.name AS classname'
		)
		->whereIn('class.id', array(1,2,3))
		->where('custom_classes.school_id', $SchoolId)
		->where('students.status','active')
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
		->orderBy('custom_classes.class_id', 'ASC')
		->orderByRaw('TRIM(custom_classes.section) ASC')
		->get();
	
		
		$query = DB::table('custom_classes')
			->join('class','class.id','=','custom_classes.class_id')
			->join('students','students.custom_class_id','=' ,'custom_classes.id')
			->select('custom_classes.id','custom_classes.class_id','custom_classes.section',
			DB::raw("CASE 
				WHEN custom_classes.nomenclature IS NOT NULL AND custom_classes.nomenclature <> '' 
				THEN custom_classes.nomenclature 
				ELSE class.name 
			END AS classname")

			// 'class.name AS classname'
			)
		->Where('custom_classes.school_id', $SchoolId)
		->where('students.status','active')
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
		->orderBy('custom_classes.class_id', 'ASC')
		->orderByRaw('TRIM(custom_classes.section) ASC');

		$seniorclasses = (clone $query)->whereIn('class.id', [4, 5, 6, 7, 8, 9, 10, 11, 12])->get();
		$additionalClasses = (clone $query)->whereIn('class.id', [9, 10, 11, 12])->get();
		
		
		$students = DB::table('students')
		->join('custom_classes', 'students.custom_class_id', '=', 'custom_classes.id')
		->join('class', 'class.id', '=', 'custom_classes.class_id')
		->select(
			'students.id',
			'students.rollno',
			'students.student_name',
			'students.custom_class_id',
			'custom_classes.section',
			DB::raw("CASE 
				WHEN custom_classes.nomenclature IS NOT NULL AND custom_classes.nomenclature <> '' 
				THEN custom_classes.nomenclature 
				ELSE class.name 
			END AS classname")
		)
		->where('students.school_id', $SchoolId)
		->orderBy('custom_classes.orders', 'ASC')
		->get();

		$TermMasterId =  $this->getTermId($SchoolId);
		
		
		
		
		

		if($skillReport->skill_name == 'BMI' && $SeniorBMI == false)
		{
			//die('---part1---');
			$title = $skillReport->skill_name;
			return view('assessor.input-form.bmi', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId'));
		}
		elseif($skillReport->skill_name == 'BMI' && $SeniorBMI == true)
		{
			$classes = $seniorclasses;
			$title = $skillReport->skill_name;
			return view('assessor.input-form.senior-bmi', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId'));
		}
		elseif($skillReport->skill_name == 'Flamingo Balance Test' && $SeniorBMI == false)
		{
			$title = $skillReport->skill_name;
			return view('assessor.input-form.flamingo', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId'));	
		}
		elseif($skillReport->skill_name == 'Plate Tapping' && $SeniorBMI == false)
		{
			$title = $skillReport->skill_name;
			return view('assessor.input-form.plate-tapping', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId'));
		}
		elseif($skillReport->skill_name == 'Push Ups')
		{
			$classes = $seniorclasses;
			$title = $skillReport->skill_name;
			return view('assessor.input-form.muscular-endurance', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId'));
		}
		elseif($skillReport->skill_name == 'Partial curl up 30 sec' && $SeniorBMI == false)
		{
		
			$classes = $seniorclasses;
			$title = $skillReport->skill_name;
			return view('assessor.input-form.strength', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId'));
		}
		elseif($skillReport->skill_name == 'Sit and Reach Test')
		{
			$classes = $seniorclasses;
			$title = $skillReport->skill_name;
			return view('assessor.input-form.flexibility', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId'));
		}
		elseif($skillReport->skill_name == '50 mt. dash' || $skillReport->skill_name == '600 meter run/walk')
		{
			$classes = $seniorclasses;
			$title = $skillReport->skill_name;
			return view('assessor.input-form.speed', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId'));
		}
		elseif($skillReport->skill_name == 'WingSpan')
		{

			$classes = $seniorclasses;
			$title = $skillReport->skill_name;
			return view('assessor.input-form.wingspan', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId'));
		}
		// additional tests for cbse report 
		//flexed/Bent Arm hang
		elseif($skillReport->skill_name == 'Flexed/Bent Arm Hang'  && $SeniorBMI == true)
		{
			$classes = $additionalClasses;
			$title = $skillReport->skill_name;
			return view('assessor.input-form.flexed-bent-armhang', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId'));
		}
		// Flamingo Balance for cbse
		elseif($skillReport->skill_name == 'Flamingo Balance Test' && $SeniorBMI == true)
		{
			$classes = $additionalClasses;
			$title = $skillReport->skill_name;
			return view('assessor.input-form.flamingo', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId'));
		}
		// Shuttle Run (4×10 m) for cbse
		elseif($skillReport->skill_name == 'Shuttle Run (4×10 m)' && $SeniorBMI == true)
		{
			$classes = $additionalClasses;
			$title = $skillReport->skill_name;
			return view('assessor.input-form.shuttle-run', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId'));
		}
		// Vertical Jump for cbse
		elseif($skillReport->skill_name == 'Vertical Jump' && $SeniorBMI == true)
		{
			$classes = $additionalClasses;
			$title = $skillReport->skill_name;
			return view('assessor.input-form.vertical-jump', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId'));
		}
		// Plate Tapping for cbse 
		elseif(($skillReport->skill_name == 'Plate Tapping'  || $skillReport->skill_name == 'Bow Hand Holding' || $skillReport->skill_name == 'Plank Test' ) && $SeniorBMI == true) 
		{
			$classes = $additionalClasses;
			$title = $skillReport->skill_name;
			
			return view('assessor.input-form.plate-tapping', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId'));	
		}
		//Alternative Hand Wall Toss for cbse 
		elseif($skillReport->skill_name == 'Alternative Hand Wall Toss Test' && $SeniorBMI == true)
		{  
			$classes = $additionalClasses;
			$title = $skillReport->skill_name;
			return view('assessor.input-form.hand-toss', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId'));
		}
		elseif($skillReport->skill_name == 'Medicine Ball Throw')
		{  
		     
			$classes = $additionalClasses;
			$title = $skillReport->skill_name;
			
			return view('assessor.input-form.strength', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId'));
		}
		
		
		elseif($skillReport->skill_name == 'Bow Hand Holding' || $skillReport->skill_name == 'Plank Test' ) 
		{
			$classes = $additionalClasses;
			$title = $skillReport->skill_name;
			
			return view('assessor.input-form.plate-tapping', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId'));	
		}
		
		elseif($skillReport->skill_name == '60 m / 100 m / 200 m' || $skillReport->skill_name == '300 m / 400 m / 600 m' || $skillReport->skill_name == '800 m / 1500 m' || $skillReport->skill_name == 'Long Distances' || $skillReport->skill_name == '80 m Hurdles' || $skillReport->skill_name == 'Race Walk')
		{  
			$classes = $additionalClasses;
			$title = $skillReport->skill_name;
			
			return view('assessor.input-form.athletic_60', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId'));
			
		}
		elseif($skillReport->skill_name == 'Long Jump / Triple Jump')
		{  
			$classes = $additionalClasses;
			$title = $skillReport->skill_name;
			
			die('---Long Jump / Triple Jump---');			
			
			return view('assessor.input-form.strength', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId'));
		}elseif($skillReport->skill_name == 'High Jump')
		{  
			$classes = $additionalClasses;
			$title = $skillReport->skill_name;
			
			die('---High Jump---');			
			
			return view('assessor.input-form.strength', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId'));
		}elseif($skillReport->skill_name == 'Shot Put')
		{  
			$classes = $additionalClasses;
			$title = $skillReport->skill_name;
			
			die('---Shot Put---');			
			
			return view('assessor.input-form.strength', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId'));
		}elseif($skillReport->skill_name == 'Javelin')
		{  
			$classes = $additionalClasses;
			$title = $skillReport->skill_name;
			
			die('---Javelin---');			
			
			return view('assessor.input-form.strength', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId'));
		}elseif($skillReport->skill_name == 'Triathlon')
		{  
			$classes = $additionalClasses;
			$title = $skillReport->skill_name;
			
			die('---Triathlon---');			
			
			return view('assessor.input-form.strength', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId'));
		}
		// need to be remove 
		else
		{
			$classes = $selectedClass;
			return view('assessor.input-form.fms-types', compact('title', 'skillTypes', 'skillReportId', 'TestTypeMasterID', 'classes', 'SchoolId','students'));
		}
	}
	

   
    function SubmitFMSType(Request $request) {
			
		$alldata = $request->all();
		$userId  = \Auth::id();
		
		if(Session::get('SelectSchoolId'))
		{	
			$SchoolId = Session::get('SelectSchoolId');
			
		}else
		{
			
			$SchoolTrainers = DB::table('school_trainers')
			->join('schools','schools.id','=','school_trainers.school_id')
			->select('schools.school_name','schools.id','schools.logo')
			->where('school_trainers.trainer_id',$userId)->where('school_trainers.status', 1)->get();

			$SchoolId = $SchoolTrainers[0]->id;
		  	
		}
		
		$TermMasterId =  $this->getTermId($SchoolId);

		if(!empty($alldata['description']) && count($alldata['description']) > 0) {

			foreach($alldata['description'] as $key =>$val)	{

				$TypeMapping = new SkillReportSkillTypeTermTypeMapping();
				$TypeMapping->school_id         = $alldata['SchoolId'];
				$TypeMapping->term_master_id    = $TermMasterId;
				$TypeMapping->student_id        = $alldata['student_id'];
				$TypeMapping->skill_report_id   = $alldata['skillReportId'];
				$TypeMapping->skill_type_id     = $val;
				$TypeMapping->skill_type_value  = !empty($val)?'Y':'';
				//$TypeMapping->term_type_id    = $request->sector;
				$TypeMapping->term_type_id      =  1;
				$TypeMapping->status      		=  1;
				$TypeMapping->created_at        = now();
				$TypeMapping->updated_at        = now();
				$TypeMapping->save();
				
			}

			$score = count($alldata['description']) . ' / 5';			
			$this->UpdateLowerTestStatus($alldata['student_id'], $TermMasterId, $alldata['skillReportId'], $score, $alldata['SchoolId'], null, null);
			
			$message = $this->TestMessage($alldata['student_id'],$alldata['skillReportId']);
			return response()->json(['success' => true,'message' => $message]);
			
		} else {	
			
			return response()->json(['success' => false,'message' => 'Something went wrong.']);
		}
				
			
	}

    public function SubmitBMIRecord(Request $request) {
	   
	    $alldata = $request->all();
		$userId  = \Auth::id();
		
		if(Session::get('SelectSchoolId')) 	{	
			$SchoolId = Session::get('SelectSchoolId');
			
		}else {			
			$SchoolTrainers = DB::table('school_trainers')
			->join('schools','schools.id','=','school_trainers.school_id')
			->select('schools.school_name','schools.id','schools.logo')
			->where('school_trainers.trainer_id',$userId)->where('school_trainers.status', 1)->get();
			$SchoolId = $SchoolTrainers[0]->id;		  	
		}		
		
		$TermMasterId =  $this->getTermId($SchoolId);

		$student = Sstudent::where('id',$alldata['student_id'])->select('gender','dob')->first();
		$dob = Carbon::parse($student->dob);
	    $studentAge = $dob->age;
	    $studentGender = $student->gender;
	    $ageGender = $studentAge . strtolower(substr($studentGender, 0, 1));

		if($alldata['height'] !='' &&  $alldata['weight'] !='') {
				
		    $HeightMM = $alldata['height'] / 100; 
			$BMI = $alldata['weight'] / ($HeightMM * $HeightMM);


			/* SP for calculating BMI benchmark */
			$result = DB::selectOne("CALL GetBmiLevel(?, ?)", [$ageGender, $BMI]); 

		
			$Result = new SeniorTestResult();
			
			$Result->SchoolID     = $alldata['SchoolId'];
			$Result->StudentID    = $alldata['student_id'];
			$Result->TermId       = $TermMasterId;
			$Result->TestTypeID   = $alldata['skillReportId'];
			$Result->Score   	  = $BMI;
			$Result->created_at   = now();
			$Result->CreatedBy    = $userId;
			$Result->updated_at   = now();
			$Result->ModifiedBy   = $userId;
			$Result->height       = $alldata['height'];
			$Result->weight       = $alldata['weight'];
			$Result->level        = $result->level_code;
			$Result->save();
		
			$BMIValue = round($BMI, 2);
			$BMIDisplay = $BMIValue. ' kg/m²'; // not in use 

			if($request->input('testtype') === 'seniorbmi') {

				// Need to craete the Method
				$this->UpdateSeniorTestStatus($alldata['student_id'],$TermMasterId, $alldata['skillReportId'],$BMIValue,$alldata['SchoolId'], $alldata['height'], $alldata['weight']);
			}

			if($request->input('testtype') === 'juniorbmi') {				
				$this->UpdateLowerTestStatus($alldata['student_id'], $TermMasterId, $alldata['skillReportId'], $BMIValue, $alldata['SchoolId'], $alldata['height'], $alldata['weight']);
			}
	
			$message = $this->TestMessage($alldata['student_id'],$alldata['skillReportId']);
			return response()->json(['success' => true,'message' => $message]);
		} else {
			return response()->json(['success' => false,'message' => 'Something went wrong.']);
		}
	   
	   
    }
   

  	function timeToMilliseconds($time) {
	    list($minutes, $seconds, $milliseconds) = explode(":", $time);
	    $totalMilliseconds = ($minutes * 60 * 1000) + ($seconds * 1000) + $milliseconds;
	    return $totalMilliseconds;
	}


    public function SubmitFlamingoRecord(Request $request) {
	   
	    $alldata = $request->all();
		$userId  = \Auth::id();

		$class = $request->class;
		preg_match('/\d+/', $class, $matches);
		$classNumber = $matches[0] ?? null;
		
		if(Session::get('SelectSchoolId'))
		{	
			$SchoolId = Session::get('SelectSchoolId');
			
		}else
		{
			
			$SchoolTrainers = DB::table('school_trainers')
			->join('schools','schools.id','=','school_trainers.school_id')
			->select('schools.school_name','schools.id','schools.logo')
			->where('school_trainers.trainer_id',$userId)->where('school_trainers.status', 1)->get();

			$SchoolId = $SchoolTrainers[0]->id;
		  	
		}
		
		
		$TermMasterId =  $this->getTermId($SchoolId);
		

		$checktime = $this->timeToMilliseconds($alldata['timetaken']);
		$checkSeconds = intval($checktime / 1000);
		$pauseCount = $alldata['total_number'];

		if ($checkSeconds < 30 && $alldata['total_number'] > 14) {
		    $alldata['total_number'] = 1000;
		}else if ($checkSeconds < 60 && $alldata['total_number'] > 26) {
		    $alldata['total_number'] = 500;
		}else{
			$alldata['total_number'] = $pauseCount;

		}

		if($alldata['total_number'] >='00' && $alldata['student_id'] !='') 	{

		
		    // $levels = $this->GetFitnessLevel($alldata['student_id'], $alldata['TestTypeMasterID'], $alldata['total_number'], 'Less_is_better');
			$levels = $this->GetFitnessTestLevel($alldata['student_id'], $alldata['TestTypeMasterID'], $alldata['total_number'], 'Less_is_better');

			$Result = new SeniorTestResult();
			
			$Result->SchoolID     = $alldata['SchoolId'];
			$Result->StudentID    = $alldata['student_id'];
			$Result->TermId       = $TermMasterId;
			$Result->TestTypeID   = $alldata['skillReportId'];
			$Result->Score   	  = $alldata['total_number'];
			$Result->created_at   = now();
			$Result->CreatedBy    = $userId;
			$Result->updated_at   = now();
			$Result->ModifiedBy   = $userId;
			$Result->level        = $levels;
			$Result->save();
		
			// $score = $alldata['total_number'] .' times';
			if($classNumber < 9){
				$this->UpdateLowerTestStatus($alldata['student_id'], $TermMasterId, $alldata['skillReportId'], $alldata['total_number'], $alldata['SchoolId'], null, null);
			}else{
				// $this->UpdateSeniorTestStatus($alldata['student_id'], $TermMasterId, $alldata['skillReportId'], $alldata['total_number'] , $alldata['SchoolId'], null, null);
			}
	
			$message = $this->TestMessage($alldata['student_id'],$alldata['skillReportId']);
			return response()->json(['success' => true,'message' => $message]);
			
		}else
		{
			return response()->json(['success' => false,'message' => 'Something went wrong.']);
		}
	   
    }
  
   
    public function SubmitPlateTappingRecord(Request $request) {
	   
		$alldata = $request->all();
		$userId  = \Auth::id();
		

		if(Session::get('SelectSchoolId'))
		{	
			$SchoolId = Session::get('SelectSchoolId');
			
		}else
		{
			
			$SchoolTrainers = DB::table('school_trainers')
			->join('schools','schools.id','=','school_trainers.school_id')
			->select('schools.school_name','schools.id','schools.logo')
			->where('school_trainers.trainer_id',$userId)->where('school_trainers.status', 1)->get();

			$SchoolId = $SchoolTrainers[0]->id;
		  	
		}
		
		
		$TermMasterId =  $this->getTermId($SchoolId);
		
		

		if($alldata['total_miliseconds'] !='' && $alldata['student_id'] !='')
		{

			$milliseconds = $alldata['total_miliseconds']; 
			$seconds = $milliseconds / 1000; 		    
		    $levels = $this->GetFitnessTestLevel($alldata['student_id'], $alldata['TestTypeMasterID'], $milliseconds, 'Less_is_better');

		    //$levels = $this->GetFitnessLevel($alldata['student_id'], $alldata['TestTypeMasterID'], $alldata['total_miliseconds'], 'Less_is_better');
		    
			$Result = new SeniorTestResult();
			
			$Result->SchoolID     = $alldata['SchoolId'];
			$Result->StudentID    = $alldata['student_id'];
			$Result->TermId       = $TermMasterId;
			$Result->TestTypeID   = $alldata['skillReportId'];
			$Result->Score   	  = $alldata['total_miliseconds'];
			$Result->created_at   = now();
			$Result->CreatedBy    = $userId;
			$Result->updated_at   = now();
			$Result->ModifiedBy   = $userId;
			$Result->level        = $levels;
			$Result->save();

			// $score = $seconds .' Sec';
			$this->UpdateLowerTestStatus($alldata['student_id'], $TermMasterId, $alldata['skillReportId'], $alldata['total_miliseconds'] , $alldata['SchoolId'], null, null);
	
			$message = $this->TestMessage($alldata['student_id'],$alldata['skillReportId']);
			return response()->json(['success' => true,'message' => $message]);
			
		}else
		{
			return response()->json(['success' => false,'message' => 'Something went wrong.']);
		}
	   
    }

   
    public function SubmitSpeedRecord(Request $request) 	{
		$alldata = $request->all();
		$userId  = \Auth::id();
		
		$students = $request->students ?? [];
		

		if(Session::get('SelectSchoolId'))
		{	
			$SchoolId = Session::get('SelectSchoolId');
			
		}else
		{
			
			$SchoolTrainers = DB::table('school_trainers')
			->join('schools','schools.id','=','school_trainers.school_id')
			->select('schools.school_name','schools.id','schools.logo')
			->where('school_trainers.trainer_id',$userId)->where('school_trainers.status', 1)->get();

			$SchoolId = $SchoolTrainers[0]->id;
		  	
		}
		
		
		$TermMasterId =  $this->getTermId($SchoolId);
		
		
		
		if(count($students) >0)	{
			$studentIdsArray = [];
			foreach($students as $key => $val) 	{
				
				$studentId = $val['id'];
				$studentIdsArray[] = $val['id']; 
				$studentTime = $val['time'];

				$studentTimeInSec = $studentTime / 1000;
				if($alldata['TestTypeMasterID'] == 54 || $alldata['TestTypeMasterID'] == 19){
					$levels = $this->GetFitnessTestLevel($studentId, $alldata['TestTypeMasterID'], $studentTime, 'Less_is_better');
				}

				$Result = new SeniorTestResult();
				$Result->SchoolID     = $alldata['SchoolId'];
				$Result->TermId       = $TermMasterId;
				$Result->TestTypeID   = $alldata['skillReportId'];
				$Result->StudentID    = $studentId;
				$Result->Score   	  = $studentTime;
				$Result->created_at   = now();
				$Result->CreatedBy    = $userId;
				$Result->updated_at   = now();
				$Result->ModifiedBy   = $userId;
				$Result->level        = $levels ?? '';
				$Result->save();


				// $score = $studentTimeInSec .' Sec';
				$this->UpdateSeniorTestStatus($studentId,$TermMasterId, $alldata['skillReportId'],$studentTime,$alldata['SchoolId'], null, null);
				$messages[] = $this->TestMessage($studentId, $alldata['skillReportId']);
			}

			$message = $this->TestMessage($studentIdsArray, $alldata['skillReportId']);
			return response()->json(['success' => true, 'message' => $message]);
			
			
		}else {
			return response()->json(['success' => false,'message' => 'Something went wrong.']);
		}
	
	}


    public function SubmitPushUpRecord(Request $request){
		
		$alldata = $request->all();
		$userId  = \Auth::id();
			
		if(Session::get('SelectSchoolId'))
		{	
			$SchoolId = Session::get('SelectSchoolId');
			
		}else
		{
			
			$SchoolTrainers = DB::table('school_trainers')
			->join('schools','schools.id','=','school_trainers.school_id')
			->select('schools.school_name','schools.id','schools.logo')
			->where('school_trainers.trainer_id',$userId)->where('school_trainers.status', 1)->get();

			$SchoolId = $SchoolTrainers[0]->id;
		  	
		}
		
		
		$TermMasterId =  $this->getTermId($SchoolId);
		
		if($alldata['total_push_up'] !='' && $alldata['student_id'] !='') {

			$levels = $this->GetFitnessTestLevel($alldata['student_id'], $alldata['TestTypeMasterID'], $alldata['total_push_up'], 'More_is_better');

			$Result = new SeniorTestResult();
			
			$Result->SchoolID     = $alldata['SchoolId'];
			$Result->StudentID    = $alldata['student_id'];
			$Result->TermId       = $TermMasterId;
			$Result->TestTypeID   = $alldata['skillReportId'];
			$Result->Score   	  = $alldata['total_push_up'];
			$Result->created_at   = now();
			$Result->CreatedBy    = $userId;
			$Result->updated_at   = now();
			$Result->ModifiedBy   = $userId;
			$Result->level        = $levels;
			$Result->save();
		
			// $score = $alldata['total_push_up'] .' times'; 	
			$this->UpdateSeniorTestStatus($alldata['student_id'],$TermMasterId, $alldata['skillReportId'], $alldata['total_push_up'], $alldata['SchoolId'], null, null);

			$message = $this->TestMessage($alldata['student_id'],$alldata['skillReportId']);
			return response()->json(['success' => true,'message' => $message]);
			
		}else {
		     return response()->json(['success' => false,'message' => 'Something went wrong.']);
		}


	}		
	
	
	public function SubmitPartialCurlUpRecord(Request $request)
	{
		
		$alldata = $request->all();
		$userId  = \Auth::id();
	
	
		if(Session::get('SelectSchoolId'))
		{	
			$SchoolId = Session::get('SelectSchoolId');
			
		}else
		{
			
			$SchoolTrainers = DB::table('school_trainers')
			->join('schools','schools.id','=','school_trainers.school_id')
			->select('schools.school_name','schools.id','schools.logo')
			->where('school_trainers.trainer_id',$userId)->where('school_trainers.status', 1)->get();

			$SchoolId = $SchoolTrainers[0]->id;
		  	
		}
		
		
		$TermMasterId =  $this->getTermId($SchoolId);
		
		
		if($alldata['count_total_number'] !='' && $alldata['student_id'] !='') {

			$levels=$this->GetFitnessTestLevel($alldata['student_id'], $alldata['TestTypeMasterID'], $alldata['count_total_number'], 'More_is_better');

			$Result = new SeniorTestResult();
			
			$Result->SchoolID     = $alldata['SchoolId'];
			$Result->StudentID    = $alldata['student_id'];
			$Result->TermId       = $TermMasterId;
			$Result->TestTypeID   = $alldata['skillReportId'];
			$Result->Score   	  = $alldata['count_total_number'];
			$Result->created_at   = now();
			$Result->CreatedBy    = $userId;
			$Result->updated_at   = now();
			$Result->ModifiedBy   = $userId;
			$Result->level        = $levels;
			$Result->save();
		
			// $score = $alldata['count_total_number'] .' times';
			$this->UpdateSeniorTestStatus($alldata['student_id'],$TermMasterId, $alldata['skillReportId'], $alldata['count_total_number'], $alldata['SchoolId'], null, null);

			$message = $this->TestMessage($alldata['student_id'],$alldata['skillReportId']);
			return response()->json(['success' => true,'message' => $message]);
			
		}else
		{
					return response()->json(['success' => false,'message' => 'Something went wrong.']);
		}
	}

	/**Test Submission manually 
	 * add by Ashish
	 * 09/12/2026
	 * */ 
	public function AlternativeHandTossRecord(Request $request){		
		$alldata = $request->all();
		$userId  = \Auth::id();
	
		if(Session::get('SelectSchoolId'))
		{	
			$SchoolId = Session::get('SelectSchoolId');
			
		}else
		{
			
			$SchoolTrainers = DB::table('school_trainers')
			->join('schools','schools.id','=','school_trainers.school_id')
			->select('schools.school_name','schools.id','schools.logo')
			->where('school_trainers.trainer_id',$userId)->where('school_trainers.status', 1)->get();

			$SchoolId = $SchoolTrainers[0]->id;
		  	
		}
		
		
		$TermMasterId =  $this->getTermId($SchoolId);
		
		
		if($alldata['count_total_number'] !='' && $alldata['student_id'] !='') {

			$levels=$this->GetFitnessTestLevel($alldata['student_id'], $alldata['TestTypeMasterID'], $alldata['count_total_number'], 'More_is_better');

			$Result = new SeniorTestResult();
			
			$Result->SchoolID     = $alldata['SchoolId'];
			$Result->StudentID    = $alldata['student_id'];
			$Result->TermId       = $TermMasterId;
			$Result->TestTypeID   = $alldata['skillReportId'];
			$Result->Score   	  = $alldata['count_total_number'];
			$Result->created_at   = now();
			$Result->CreatedBy    = $userId;
			$Result->updated_at   = now();
			$Result->ModifiedBy   = $userId;
			$Result->level        = $levels;
			$Result->save();
		
			// $score = $alldata['count_total_number'] .' times';
			$this->UpdateSeniorTestStatus($alldata['student_id'],$TermMasterId, $alldata['skillReportId'], $alldata['count_total_number'], $alldata['SchoolId'], null, null);

			$message = $this->TestMessage($alldata['student_id'],$alldata['skillReportId']);
			return response()->json(['success' => true,'message' => $message]);
			
		}else
		{
			return response()->json(['success' => false,'message' => 'Something went wrong.']);
		}
	}

	public function SubmitWingSpanRecord(Request $request) {   
		$alldata = $request->all();
		
		$userId  = \Auth::id();
		
		if(Session::get('SelectSchoolId')) 	{	
			$SchoolId = Session::get('SelectSchoolId');
			
		}else {			
			$SchoolTrainers = DB::table('school_trainers')
			->join('schools','schools.id','=','school_trainers.school_id')
			->select('schools.school_name','schools.id','schools.logo')
			->where('school_trainers.trainer_id',$userId)->where('school_trainers.status', 1)->get();
			$SchoolId = $SchoolTrainers[0]->id;		  	
		}		
		
		$TermMasterId =  $this->getTermId($SchoolId);

		$student = Sstudent::where('id',$alldata['student_id'])->select('gender','dob')->first();
		$dob = Carbon::parse($student->dob);
		$studentAge = $dob->age;
		$studentGender = $student->gender;
		$ageGender = $studentAge . strtolower(substr($studentGender, 0, 1));

		if($alldata['wingspan_height'] !='') {
				
	
			$Result = new SeniorTestResult();
			
			$Result->SchoolID     = $alldata['SchoolId'];
			$Result->StudentID    = $alldata['student_id'];
			$Result->TermId       = $TermMasterId;
			$Result->TestTypeID   = $alldata['skillReportId'];
			$Result->Score   	  = $alldata['wingspan_height'];
			$Result->created_at   = now();
			$Result->CreatedBy    = $userId;
			$Result->updated_at   = now();
			$Result->ModifiedBy   = $userId;
			$Result->wingspan       = $alldata['wingspan_height'];
			$Result->save();

			$this->UpdateSeniorTestStatus($alldata['student_id'],$TermMasterId, $alldata['skillReportId'], $alldata['wingspan_height'], $alldata['SchoolId'], null, null);

			$message = $this->TestMessage($alldata['student_id'],$alldata['skillReportId']);
			return response()->json(['success' => true,'message' => $message]);
		} else {
			return response()->json(['success' => false,'message' => 'Something went wrong.']);
		}
	   
	   
    }
	
	public function SubmitVerticalJump(Request $request){
		
		$alldata = $request->all();
		$userId  = \Auth::id();
		
		if(Session::get('SelectSchoolId'))
		{	
			$SchoolId = Session::get('SelectSchoolId');
			
		}else
		{
			
			$SchoolTrainers = DB::table('school_trainers')
			->join('schools','schools.id','=','school_trainers.school_id')
			->select('schools.school_name','schools.id','schools.logo')
			->where('school_trainers.trainer_id',$userId)->where('school_trainers.status', 1)->get();

			$SchoolId = $SchoolTrainers[0]->id;
		  	
		}
		
		
		$TermMasterId =  $this->getTermId($SchoolId);
		
		
		if($alldata['result'] !='' && $alldata['student_id'] !='') 	{

			$studentScore = $alldata['result'] / 10;
			$levels = $this->GetFitnessTestLevel($alldata['student_id'], $alldata['TestTypeMasterID'], $alldata['result'], 'More_is_better');

			$Result = new SeniorTestResult();
			
			$Result->SchoolID     = $alldata['SchoolId'];
			$Result->StudentID    = $alldata['student_id'];
			$Result->TermId       = $TermMasterId;
			$Result->TestTypeID   = $alldata['skillReportId'];
			$Result->InitialScore = $alldata['initial_cm'];
			$Result->FinalScore   = $alldata['final_cm'];
			$Result->Score   	  = $alldata['result'];
			$Result->created_at   = now();
			$Result->CreatedBy    = $userId;
			$Result->updated_at   = now();
			$Result->ModifiedBy   = $userId;
			$Result->level        = $levels;
			$Result->save();
				
			// $score = $studentScore .' cm';
			$this->UpdateSeniorTestStatus($alldata['student_id'],$TermMasterId, $alldata['skillReportId'], $alldata['result'], $alldata['SchoolId'], null, null);

			$message = $this->TestMessage($alldata['student_id'],$alldata['skillReportId']);
			return response()->json(['success' => true,'message' => $message]);

		}else
		{
			return response()->json(['success' => false,'message' => 'Something went wrong.']);
		}
		
	}

	public function SubmitFlexedBentArmHang(Request $request) {
	   
		$alldata = $request->all();
		$userId  = \Auth::id();
		

		if(Session::get('SelectSchoolId'))
		{	
			$SchoolId = Session::get('SelectSchoolId');
			
		}else
		{
			
			$SchoolTrainers = DB::table('school_trainers')
			->join('schools','schools.id','=','school_trainers.school_id')
			->select('schools.school_name','schools.id','schools.logo')
			->where('school_trainers.trainer_id',$userId)->where('school_trainers.status', 1)->get();

			$SchoolId = $SchoolTrainers[0]->id;
		  	
		}
		
		
		$TermMasterId =  $this->getTermId($SchoolId);
		
		

		if($alldata['total_miliseconds'] !='' && $alldata['student_id'] !='')
		{

			$milliseconds = $alldata['total_miliseconds']; 
			$seconds = $milliseconds / 1000; 		    
		    $levels = $this->GetFitnessTestLevel($alldata['student_id'], $alldata['TestTypeMasterID'], $milliseconds, 'Less_is_better');

		    //$levels = $this->GetFitnessLevel($alldata['student_id'], $alldata['TestTypeMasterID'], $alldata['total_miliseconds'], 'Less_is_better');
		    
			$Result = new SeniorTestResult();
			
			$Result->SchoolID     = $alldata['SchoolId'];
			$Result->StudentID    = $alldata['student_id'];
			$Result->TermId       = $TermMasterId;
			$Result->TestTypeID   = $alldata['skillReportId'];
			$Result->Score   	  = $alldata['total_miliseconds'];
			$Result->created_at   = now();
			$Result->CreatedBy    = $userId;
			$Result->updated_at   = now();
			$Result->ModifiedBy   = $userId;
			$Result->level        = $levels;
			$Result->save();

			// $score = $seconds .' Sec';
			$this->UpdateSeniorTestStatus($alldata['student_id'], $TermMasterId, $alldata['skillReportId'], $alldata['total_miliseconds'] , $alldata['SchoolId'], null, null);
	
			$message = $this->TestMessage($alldata['student_id'],$alldata['skillReportId']);
			return response()->json(['success' => true,'message' => $message]);
			
		}else
		{
			return response()->json(['success' => false,'message' => 'Something went wrong.']);
		}
	   
    }

	public function SubmitShuttleRun(Request $request) {
	   
		$alldata = $request->all();
		$userId  = \Auth::id();
		if(Session::get('SelectSchoolId'))
		{	
			$SchoolId = Session::get('SelectSchoolId');
			
		}else
		{
			
			$SchoolTrainers = DB::table('school_trainers')
			->join('schools','schools.id','=','school_trainers.school_id')
			->select('schools.school_name','schools.id','schools.logo')
			->where('school_trainers.trainer_id',$userId)->where('school_trainers.status', 1)->get();

			$SchoolId = $SchoolTrainers[0]->id;
		  	
		}
		
		
		$TermMasterId =  $this->getTermId($SchoolId);
		
		

		if($alldata['total_miliseconds'] !='' && $alldata['student_id'] !='')
		{

			$milliseconds = $alldata['total_miliseconds']; 
			$seconds = $milliseconds / 1000; 		    
		    $levels = $this->GetFitnessTestLevel($alldata['student_id'], $alldata['TestTypeMasterID'], $milliseconds, 'Less_is_better');

		    //$levels = $this->GetFitnessLevel($alldata['student_id'], $alldata['TestTypeMasterID'], $alldata['total_miliseconds'], 'Less_is_better');
		    
			$Result = new SeniorTestResult();
			
			$Result->SchoolID     = $alldata['SchoolId'];
			$Result->StudentID    = $alldata['student_id'];
			$Result->TermId       = $TermMasterId;
			$Result->TestTypeID   = $alldata['skillReportId'];
			$Result->Score   	  = $alldata['total_miliseconds'];
			$Result->created_at   = now();
			$Result->CreatedBy    = $userId;
			$Result->updated_at   = now();
			$Result->ModifiedBy   = $userId;
			$Result->level        = $levels;
			$Result->save();

			// $score = $seconds .' Sec';
			$this->UpdateSeniorTestStatus($alldata['student_id'], $TermMasterId, $alldata['skillReportId'], $alldata['total_miliseconds'] , $alldata['SchoolId'], null, null);
	
			$message = $this->TestMessage($alldata['student_id'],$alldata['skillReportId']);
			return response()->json(['success' => true,'message' => $message]);
			
		}else
		{
			return response()->json(['success' => false,'message' => 'Something went wrong.']);
		}
	   
    }
	
	
	public function SubmitSitAndReachRecord(Request $request){
		
		$alldata = $request->all();
		$userId  = \Auth::id();
		
		if(Session::get('SelectSchoolId'))
		{	
			$SchoolId = Session::get('SelectSchoolId');
			
		}else
		{
			
			$SchoolTrainers = DB::table('school_trainers')
			->join('schools','schools.id','=','school_trainers.school_id')
			->select('schools.school_name','schools.id','schools.logo')
			->where('school_trainers.trainer_id',$userId)->where('school_trainers.status', 1)->get();

			$SchoolId = $SchoolTrainers[0]->id;
		  	
		}
		
		
		$TermMasterId =  $this->getTermId($SchoolId);
		
		
		if($alldata['result'] !='' && $alldata['student_id'] !='') 	{

			$studentScore = $alldata['result'] / 10;
			$levels = $this->GetFitnessTestLevel($alldata['student_id'], $alldata['TestTypeMasterID'], $alldata['result'], 'More_is_better');

			$Result = new SeniorTestResult();
			
			$Result->SchoolID     = $alldata['SchoolId'];
			$Result->StudentID    = $alldata['student_id'];
			$Result->TermId       = $TermMasterId;
			$Result->TestTypeID   = $alldata['skillReportId'];
			$Result->InitialScore = $alldata['initial_cm'];
			$Result->FinalScore   = $alldata['final_cm'];
			$Result->Score   	  = $alldata['result'];
			$Result->created_at   = now();
			$Result->CreatedBy    = $userId;
			$Result->updated_at   = now();
			$Result->ModifiedBy   = $userId;
			$Result->level        = $levels;
			$Result->save();
				
			// $score = $studentScore .' cm';
			$this->UpdateSeniorTestStatus($alldata['student_id'],$TermMasterId, $alldata['skillReportId'], $alldata['result'], $alldata['SchoolId'], null, null);

			$message = $this->TestMessage($alldata['student_id'],$alldata['skillReportId']);
			return response()->json(['success' => true,'message' => $message]);

		}else
		{
			return response()->json(['success' => false,'message' => 'Something went wrong.']);
		}
		
	}
	

	
	public function TestPageS() {

		$title = 'Seniors Report';
		$pdf = PDF::loadView('assessor.reports-senior')->setPaper('A4', 'portrait');
		return $pdf->stream($title . '.pdf');
	}
	
    public function PrimaryCLassReport() {

		$title = 'Primary CLass Report';
		$pdf = PDF::loadView('assessor.reports.primary-report')->setPaper('A4', 'portrait');
		return $pdf->stream($title . '.pdf');
	}

	public function PrimaryCLassReportHtml() {

		$title = 'Primary CLass Report Html';
		return view('assessor.reports.primary-report-html', compact('title'));

	}



	public function scan()
	{
		$title = 'Scan';
		return view('assessor.scan', compact('title'));
	}
	
	
	
	public function getStudentsRoll(Request $request) {


		$userId = Auth::id();

		if(Session::get('SelectSchoolId')) {
			$SchoolId = Session::get('SelectSchoolId');
		}else{
			$SchoolId = DB::table('school_trainers')
			->join('schools','schools.id','=','school_trainers.school_id')
			->where('school_trainers.trainer_id',$userId)
			->where('school_trainers.status', 1)
			->value('school_trainers.school_id');
		}
		
		$TermMasterId = $this->getTermId($SchoolId);

	    $school = School::find($SchoolId);
		
	    $query = $request->get('query');
	    $classCustom = $request->get('class_id'); 

		$testStatus = $request->test_status;
		$skillReportId = $request->skillReportId;
		$testType = $request->testType;

	    if (!$classCustom) {
	        return response()->json([]);
	    }

		$termMasterId =  $this->getTermId($SchoolId);
		// echo"<pre>";print_r($termMasterId);exit();

	    [$customClassId, $classId, $sectionId] = explode('-', $classCustom, 3);
		$year = date('Y');
		$month = date('m');
		$academicYear = ($month >= 4)
			? $year . '-' . ($year + 1)
			: ($year - 1) . '-' . $year;


		$getData =  DB::table('students')
				->where('school_id', (string) $SchoolId)
				->where('academic_year', $academicYear)
				->where('status','active')
				->where('class_id', $classId)
				->where('custom_class_id', $customClassId)
				->where('section_id', $sectionId);


		if($testType == 'cwsnlist'){
			$getData->where('students.is_pwd', '1')
			->join('student_rpwd_mapping', 'students.id', '=', 'student_rpwd_mapping.student_id')
	        ->join('pwd_types', 'student_rpwd_mapping.pwd_type_id', '=', 'pwd_types.id');
		}


		$select = [
	        'students.id',
	        'students.rollno',
	        'students.student_name',
	        'students.user_id',
	    ];

	    if ($testType === 'cwsnlist') {
	        $select[] = 'students.is_pwd';
	        $select[] = 'pwd_types.disability_type';
	    }

		if ($testStatus == "all" && $testType != "cwsnlist") {	

			$students = $getData
			->when((int) $classId >= 5, function ($query) {
		  
		            $query->where('students.is_pwd', '0');
		        })
			->select($select)->orderBy('rollno', 'asc')->get();

		} else if ($testStatus == "remaining" && $testType == "allFmsTest") {
			$students = $getData->whereNotExists(function ($query) use ($skillReportId,$termMasterId) {
					$query->select(DB::raw(1))
						->from('skillreport_skilltype_termtype_mapping as mapping')
						->whereRaw('mapping.student_id = students.id')
						->where('mapping.skill_report_id', '=', $skillReportId)
						->where('mapping.term_master_id', '=', $termMasterId);
				})
				// ->select('students.id', 'students.rollno', 'students.student_name', 'students.user_id')
				->select($select)->distinct()
				->orderBy('students.rollno', 'asc')
				->get();

		} else if ($testStatus == "remaining" && $testType == "cwsnlist") {
 			
			$categoryId = (int) $request->input('cwsn_type');
			$students = $getData->whereNotExists(function ($query) use ($termMasterId, $categoryId ) {
		        $query->select(DB::raw(1))
		            ->from('SeniorTestResults as mapping')
		            ->join('skill_reports', 'skill_reports.id', '=', 'mapping.TestTypeID')
		            ->join('TestTypeMaster', 'TestTypeMaster.TestTypeID', '=', 'skill_reports.TestTypeMasterID')
		            ->where('TestTypeMaster.TestCategoryID', '=', $categoryId)
		            ->whereRaw('mapping.StudentID = students.id')
		            ->where('mapping.TermId', '=', $termMasterId);
		    })
		    ->select($select)
		    ->distinct()
		    ->orderBy('students.rollno', 'asc')
		    ->get();

		} else if ($testStatus == "all" && $testType == "cwsnlist") {

			$students = $getData->select($select)->distinct()->orderBy('students.rollno', 'asc')->get();

		} else {
			
			$students = $getData
				->when((int) $classId >= 5, function ($query) {
		            $query->where('students.is_pwd', '0');
		        })
			->whereNotExists(function ($query) use ($skillReportId,$termMasterId) {
				$query->select(DB::raw(1))
					->from('SeniorTestResults as mapping')
					->whereRaw('mapping.StudentID = students.id')
					->where('mapping.TestTypeID', '=', $skillReportId)
					->where('mapping.TermId', '=', $termMasterId);
			})
			->select($select)->distinct()
			->orderBy('students.rollno', 'asc')
			->get();
		}

	    return response()->json($students);
	}
	

	public function getStudentsRoll_bk(Request $request) {


		$userId = Auth::id();

		if (Session::has('SelectSchoolId')) {
            $SchoolId = Session::get('SelectSchoolId');
        } else {
            $SchoolId = DB::table('school_trainers')
			->join('schools', 'schools.id', '=', 'school_trainers.school_id')
			->where('school_trainers.trainer_id', $userId)
			->where('school_trainers.status', 1)
			->value('schools.id');
        }

	    $school = School::find($SchoolId);
		

	    $query = $request->get('query');
	    $classCustom = $request->get('class_id'); 

		$testStatus = $request->test_status;
		$skillReportId = $request->skillReportId;
		$testType = $request->testType;

	    if (!$classCustom) {
	        return response()->json([]);
	    }

		$termMasterId =  $this->getTermId($SchoolId);
	    [$customClassId, $classId, $sectionId] = explode('-', $classCustom);

		$year = date('Y');
		$month = date('m');
		$academicYear = ($month >= 4)
			? $year . '-' . ($year + 1)
			: ($year - 1) . '-' . $year;

		$getData =  DB::table('students')
				->where('school_code', $school->school_code)
				->where('academic_year', $academicYear)
				->where('class_id', $classId)
				->where('custom_class_id', $customClassId)
				->where('section_id', $sectionId)
				->where('status','active');

		if($testType == 'cwsnlist'){
			$getData->where('students.is_pwd', '1')
			->join('student_rpwd_mapping', 'students.id', '=', 'student_rpwd_mapping.student_id')
	        ->join('pwd_types', 'student_rpwd_mapping.pwd_type_id', '=', 'pwd_types.id');

	        // ->join('pwd_category_test_mapping', 'pwd_types.pwd_cat_id', '=', 'pwd_category_test_mapping.pwd_category_id');
	        // ->where('pwd_types.pwd_cat_id', $cwsn_type);
		}


		$select = [
	        'students.id',
	        'students.rollno',
	        'students.student_name',
	        'students.user_id',
	    ];

	    if ($testType === 'cwsnlist') {
	        $select[] = 'students.is_pwd';
	        $select[] = 'pwd_types.disability_type';
	    }


		if ($testStatus == "all" && $testType != "cwsnlist") {

			$students = $getData
			->when((int) $classId >= 5, function ($query) {
		  
		            $query->where('students.is_pwd', '0');
		        })
			->select($select)->orderBy('rollno', 'asc')->get();

			//$students = $getData->select($select)->distinct()->orderBy('students.rollno', 'asc')->get();

		} else if ($testStatus == "remaining" && $testType == "allFmsTest") {
			
			$students = $getData->whereNotExists(function ($query) use ($skillReportId,$termMasterId) {
					$query->select(DB::raw(1))
						->from('skillreport_skilltype_termtype_mapping as mapping')
						->whereRaw('mapping.student_id = students.id')
						->where('mapping.skill_report_id', '=', $skillReportId)
						->where('mapping.term_master_id', '=', $termMasterId);
				})
				// ->select('students.id', 'students.rollno', 'students.student_name', 'students.user_id')
				->select($select)->distinct()
				->orderBy('students.rollno', 'asc')->get();

		} else if ($testStatus == "remaining" && $testType == "cwsnlist") {
 
			$categoryId = (int) $request->input('cwsn_type');
			$students = $getData->whereNotExists(function ($query) use ($termMasterId, $categoryId ) {
		        $query->select(DB::raw(1))
		            ->from('SeniorTestResults as mapping')
		            ->join('skill_reports', 'skill_reports.id', '=', 'mapping.TestTypeID')
		            ->join('TestTypeMaster', 'TestTypeMaster.TestTypeID', '=', 'skill_reports.TestTypeMasterID')
		            ->where('TestTypeMaster.TestCategoryID', '=', $categoryId)
		            ->whereRaw('mapping.StudentID = students.id')
		            ->where('mapping.TermId', '=', $termMasterId);
		    })
		    ->select($select)
		    ->distinct()
		    ->orderBy('students.rollno', 'asc')
		    ->get();


		} else if ($testStatus == "all" && $testType == "cwsnlist") {

			$students = $getData->select($select)->distinct()->orderBy('students.rollno', 'asc')->get();

		} else {
			
			$students = $getData
				->when((int) $classId >= 5, function ($query) {
		            $query->where('students.is_pwd', '0');
		        })
			->whereNotExists(function ($query) use ($skillReportId,$termMasterId) {
				$query->select(DB::raw(1))
					->from('SeniorTestResults as mapping')
					->whereRaw('mapping.StudentID = students.id')
					->where('mapping.TestTypeID', '=', $skillReportId)
					->where('mapping.TermId', '=', $termMasterId);
			})
			->select($select)->distinct()
			->orderBy('students.rollno', 'asc')
			->get();
		}

			
	    return response()->json($students);
	}


	public function fetchStudentDetail(Request $request) {
		
		$classId = $request->class_id;
		$customClassId = $request->custom_class_id;
		$rollNo = $request->roll_no;
		$student_id = $request->studentId;
		$skillReportId = $request->skillReportId;
		$testType = $request->testType;

		$SchoolId = $request->school_id;
		$school = School::find($SchoolId);
		$student_reg_no = $request->student_reg_no;
		
		if($student_reg_no){

			$scan_classes = $request->scan_classes;
			$classIds = collect($scan_classes)->pluck('class_id')->toArray();

			$existsInSchool = DB::table('students')
            ->where('user_id', $student_reg_no)
            ->where('school_id', $SchoolId)
            ->exists();

			if (!$existsInSchool) {
				return response()->json(['error' => false,'message' => 'You/Student are not authorised']);
			}

			$existsInClass = DB::table('students')
				->where('user_id', $student_reg_no)
				->whereIn('class_id', $classIds)
				->exists();

			if (!$existsInClass) {
				return response()->json(['error' => false,'message' => 'Student not eligible for test.']);
			}

			if (is_string($scan_classes)) {
				$scan_classes = json_decode($scan_classes, true);
			}

			$student = DB::table('students')
			->where('students.user_id', $student_reg_no)
			->join('custom_classes', 'students.class_id', '=','custom_classes.class_id')
			->join('class', 'custom_classes.class_id', '=', 'class.id')
			->join('schools', 'students.school_id', '=', 'schools.id')
			// ->join('student_rpwd_mapping', 'student_rpwd_mapping.student_id', 'students.id')
			->where('students.status', 'active')
			->where('students.school_id', $SchoolId)
			->whereIn('students.class_id', $classIds)
			->select(
				'students.id',
				'students.user_id',
				'students.rollno',
				'students.school_id',
				'students.school_code',
				'students.student_name',
				'students.gender',
				'students.dob',
				'custom_classes.id as custom_class_id',
				'custom_classes.section',
				// 'student_rpwd_mapping.anthropo_ht_id',
				// 'student_rpwd_mapping.anthropo_wt_id',
				DB::raw("
					CASE 
						WHEN custom_classes.nomenclature IS NOT NULL AND custom_classes.nomenclature <> '' 
						THEN custom_classes.nomenclature 
						ELSE class.name 
					END AS classname
				")
			)->orderBy('students.student_name')
			->first();

			$cls = $student->classname;
			$sec = $student->section;
			$className = $cls.'-'.$sec;
		}else{
			
			$className = $request->class_name;

			$student =  DB::table('students')
			->where('students.id', $student_id)
			->select('students.id', 
				'students.rollno',
				'students.user_id' ,
				'students.school_id',
				'students.school_code',
				'students.student_uid',
				'students.student_name',
				'students.gender',
				'students.custom_class_id',
				'students.class_id',
				'students.section_id',
				'students.dob',
			)
			->where('students.status','active')
			->first();

			if($request->input('testType') == 'cwsnlist'){

				$student =  DB::table('students')
				->join('student_rpwd_mapping', 'student_rpwd_mapping.student_id', 'students.id')
				->leftJoin('anthropometric_table as ht', 'ht.id', '=', 'student_rpwd_mapping.anthropo_ht_id')
	    		->leftJoin('anthropometric_table as wt', 'wt.id', '=', 'student_rpwd_mapping.anthropo_wt_id')

				->where('students.id', $student_id)
				->select('students.id', 
					'students.rollno',
					'students.user_id' ,
					'students.school_id',
					'students.school_code',
					'students.student_uid',
					'students.student_name',
					'students.gender',
					'students.custom_class_id',
					'students.class_id',
					'students.section_id',
					'students.dob',
					'student_rpwd_mapping.anthropo_ht_id',
					'student_rpwd_mapping.anthropo_wt_id',

					'ht.anthropometric_value as height_value',
			        'ht.anthropometric_type as height_type',
			        
			        // Weight values
			        'wt.anthropometric_value as weight_value',
			        'wt.anthropometric_type as weight_type'
				)
				->where('students.status','active')
				->first();
			}
			
			

			
		}
		
		
		if ($student) {

			$dob = $student->dob ;
			$age = Carbon::parse($dob)->age;
			$schoolId = $student->school_id;	        
			$termMasterId =  $this->getTermId($schoolId);

			$existingTestName = [];
			$testExists = false;

	        switch ($testType) {


	        	case 'allFmsTest':
	        		
	        		$testExists = DB::table('skillreport_skilltype_termtype_mapping')   
	                ->where('student_id', $student->id)
	                ->where('school_id', $schoolId)
	                ->where('term_master_id', $termMasterId)
	                ->where('skill_report_id', $skillReportId)
	                ->exists();
	        		break;

	        	case 'fitnessTest':

	        		$testExists = DB::table('SeniorTestResults')    
	                ->where('StudentID', $student->id)
	                ->where('SchoolID', $schoolId)
	                ->where('TermId', $termMasterId)
	                ->where('TestTypeID', $skillReportId)
	                ->exists();
	        		break;
	        		
	        	case 'cwsnlist':
	        		
	        		
	                /*
	        		$testExists = DB::table('SeniorTestResults')    
	                ->where('StudentID', $student->id)
	                ->where('SchoolID', $schoolId)
	                ->where('TermId', $termMasterId)
	                ->where('TestTypeID', $skillReportId)
	                ->exists();
					*/

	                $targetCategory = DB::table('skill_reports')
			        ->join('TestTypeMaster', 'TestTypeMaster.TestTypeID', '=', 'skill_reports.TestTypeMasterID')
			        ->where('skill_reports.id', $skillReportId)
			        ->select('TestTypeMaster.TestCategoryID')
			        ->first();

	 


	                if ($targetCategory) {

				        $existingRecord = DB::table('SeniorTestResults')
				            ->join('skill_reports', 'skill_reports.id', '=', 'SeniorTestResults.TestTypeID')
				            ->join('TestTypeMaster', 'TestTypeMaster.TestTypeID', '=', 'skill_reports.TestTypeMasterID')
				            ->where('SeniorTestResults.StudentID', $student->id)
				            ->where('SeniorTestResults.SchoolID', $schoolId)
				            ->where('SeniorTestResults.TermId', $termMasterId)
				            ->where('TestTypeMaster.TestCategoryID', $targetCategory->TestCategoryID)
				            ->select('skill_reports.skill_name as test_name')
				            ->first();

				        if ($existingRecord) {
				            $testExists = true;
				            $existingTestName = [
				            	'test_category' => DB::table('TestCategoryMaster')->where('TestCategoryID',$targetCategory->TestCategoryID)->value('TestCategoryName'),
				            	'test_name' => $existingRecord->test_name,
				        	];

				        }
				    }
				    

	        		break;

	        	default:
	        		
	        		break;
	        }


	        // echo "<pre>"; print_r($student); //exit();
			return response()->json([
				'success' => true,
				'data' => [
					'name' => $student->student_name,
					'class_name' => $className ?? 'N/A',
					'student_registration_no' => $student->user_id ?? 'N/A',
					'student_id' => $student->id ?? 'N/A',
					'Age' => $age ?? 'N/A',
					'Gender' => $student->gender ?? 'N/A',
					'student_roll_no' =>$student->rollno ?? 'N/A',
					'test_already_given' => $testExists ? true : false,
					'existingTestName' => $existingTestName,

					'anthropo_ht_id' => $student->anthropo_ht_id ?? null,
					'anthropo_wt_id' => $student->anthropo_wt_id ?? null,
					'height_value'  =>  $student->height_value ?? null,
					'height_type'  =>  $student->height_type ?? null,

					'weight_value'  =>  $student->weight_value ?? null,
					'weight_type'  =>  $student->weight_type ?? null,
				]
			]);

		} else 	{
			return response()->json(['success' => false,'message' => 'The student is not found in selected class.']);
		}
    }


    /**
     * Date : 01-05-2025.
     * Clear Existing Records If Retake Of Test Is Required.
     * */
	public function clearExistingRecords(Request $request) {



	    $studentId = $request->student_id;
	    $classId   = $request->class_id;
	    $testType = $request->testType;

	    try {

	        //$schoolId = $request->school_id;
	        $termMasterId =  $this->getTermId($request->school_id);

		 // echo "<pre";  print_r($termMasterId);exit();

			switch ($testType) {
	        	case 'allFmsTest':
	        		$testExists = DB::table('skillreport_skilltype_termtype_mapping')
	                ->where('student_id', $studentId)
	                ->where('school_id', $request->school_id)
	                ->where('term_master_id', $termMasterId)
	                ->where('skill_report_id', $request->skillReportId)
	                ->delete();
	                $this->UpdateLowerTestStatus($studentId, $termMasterId, $request->skillReportId, null, $request->school_id, null, null);
	        		break;

	        	case 'fitnessTest':
	        		$testExists = DB::table('SeniorTestResults')
	                ->where('StudentID', $studentId)
	                ->where('SchoolID', $request->school_id)
	                ->where('TermId', $termMasterId)
	                ->where('TestTypeID', $request->skillReportId)
	                ->delete();

	                if($request->skillReportId == 18){
	                	//UpdateFitnessTestResults::dispatch($studentId,$termMasterId, $request->skillReportId,'---', $schoolId, '', '');
	                    $this->UpdateLowerTestStatus($studentId, $termMasterId, $request->skillReportId, null, $request->school_id, '', '');
						$this->UpdateSeniorTestStatus($studentId, $termMasterId, $request->skillReportId, null, $request->school_id, '', '');
	                }else{
	                    //UpdateFitnessTestResults::dispatch($studentId,$termMasterId, $request->skillReportId,'---', $schoolId, null, null);

	                    $this->UpdateLowerTestStatus($studentId, $termMasterId, $request->skillReportId, null, $request->school_id, null, null);
						$this->UpdateSeniorTestStatus($studentId, $termMasterId, $request->skillReportId, null, $request->school_id, '', '');
	                }

	        		break;

	          	case 'cwsnlist':


	          		$skill_reports_id = (int) $request->input('skillReportId');

	           		$categoryInfo = DB::table('skill_reports')
			        ->join('TestTypeMaster', 'TestTypeMaster.TestTypeID', '=', 'skill_reports.TestTypeMasterID')
			        ->where('skill_reports.id', $skill_reports_id)
			        ->select('TestTypeMaster.TestCategoryID')
			        ->first();

			        /*
			        $testCategoryID = $categoryInfo ? $categoryInfo->TestCategoryID : null;

			        $testExists = DB::table('SeniorTestResults as mapping')
			        ->join('skill_reports', 'skill_reports.id', '=', 'mapping.TestTypeID')
			        ->join('TestTypeMaster', 'TestTypeMaster.TestTypeID', '=', 'skill_reports.TestTypeMasterID')
			        ->where('TestTypeMaster.TestCategoryID', '=', $testCategoryID)
			        ->where('mapping.StudentID', '=', $studentId)
			        ->where('mapping.TermId', '=', $termMasterId)
			        ->delete();
					*/

	        		if ($categoryInfo) {
				  	
				  		if( (int) $request->skillReportId === 33){

				        	DB::table('SeniorTestResults')->where('StudentID', $studentId)
				        	->where('TermId', $termMasterId)->where('TestTypeID', 32)
	                        ->update([
	                            'Score' => 1001,
	                            'updated_at' => now()
	                        ]);

	                        $this->UpdateCWSNTestStatus($studentId, $termMasterId, 32, null, $request->school_id, '', '');
				        }


				        DB::table('SeniorTestResults')
				            ->where('StudentID', $studentId)
				            ->where('TermId', $termMasterId)
				            ->whereIn('TestTypeID', function($query) use ($categoryInfo) {
				                $query->select('skill_reports.id')
				                      ->from('skill_reports')
				                      ->join('TestTypeMaster', 'TestTypeMaster.TestTypeID', '=', 'skill_reports.TestTypeMasterID')
				                      ->where('TestTypeMaster.TestCategoryID', $categoryInfo->TestCategoryID);
				            })->delete();

				    }



	                $this->UpdateCWSNTestStatus($studentId, $termMasterId, $request->skillReportId, null, $request->school_id, '', '');

	        	default:
	        		
	        		break;
	        }

	        return response()->json([
	            'success' => true,
	            'message' => 'Old test record has been removed. You can now retake the test.'
	        ]);

	    } catch (\Exception $e) {
	        return response()->json([
	            'success' => false,
	            'message' => 'Error while deleting test records: ' . $e->getMessage()
	        ], 500);
	    }
	}


	/**
	 * Get Fitness Level Based on Score and Benchmark. 
	 * */
    private function GetFitnessTestLevel($Student_id, $TestTypeMasterID, $Score, $ScoreCritera) {

		$student = Sstudent::where('id', $Student_id)->select('gender','dob')->first();
		$dob = Carbon::parse($student->dob);
	    $studentAge = $dob->age;
	    $gender = strtolower($student->gender) === 'male' ? 'Boys' : 'Girls';
	    
	    $result = DB::selectOne("SELECT get_fitness_level(:skill_report_id, :age, :gender, :score, :criteria) AS level", [
            'skill_report_id' => $TestTypeMasterID,
            'age'             => $studentAge,
            'gender'          => $gender,
            'score'           => $Score,
            'criteria'        => $ScoreCritera,
        ]);

        return $result->level ?? 'N.A.';
	}

	protected function TestMessage($studentIds, $testTypeId) {

	    $testNames = [
	        1  => 'Running',
	        2  => 'Hopping',
	        3  => 'Jumping & Landing',
	        4  => 'One Foot Balance',
	        5  => 'Skipping',
	        6  => 'Dodging',
	        7  => 'Catching & Receiving Bounce Ball',
	        8  => 'Catching Small Ball With Two Hands',
	        9  => 'Under Arm Throw',
	        10 => 'Over Arm Throw',
	        11 => 'Striking drop & hit forward',
	        12 => 'Dribbling With Hands',
	        13 => 'Dribbling With Feet',
	        14 => 'Kicking Stationary Ball',
	        15 => 'Beam Walk',
	        16 => 'Plate Tapping',
	        17 => 'Flamingo Balance',
	        18 => 'BMI',
	        19 => '50 Mt. Dash',
	        20 => '600 meter run/walk',
	        21 => 'Partial curl up 30 sec',
	        22 => 'Sit and Reach Test',
	        23 => 'Push Ups',
	        24 => 'Shuttle Run (4×10 m)',
	        25 => 'Vertical Jump',
	        26 => 'Alternative Hand Wall Toss Test',
	        27 => 'Flexed/Bent Arm Hang',
			28 => 'wingSpan',
			
	    ];

	    if (!isset($testNames[$testTypeId])) {
	        return "Unknown test (ID: {$testTypeId}).";
	    }

	    $studentIds = is_array($studentIds) ? $studentIds : [$studentIds];
	    $studentNames = DB::table('students')->whereIn('id', $studentIds)->pluck('student_name')->toArray();

	    if (empty($studentNames)) {
	        return "No student found for this test.";
	    }

	    if (count($studentNames) === 1) {
	        $namesStr = $studentNames[0];
	    } else {
	        $last = array_pop($studentNames);
	        $namesStr = implode(', ', $studentNames) . ' and ' . $last;
	    }

	    return "The {$testNames[$testTypeId]} score for {$namesStr} have been submitted successfully.";
	}


    public function enterTest($schoolId = 2831)  {

	    $columns = [
	        22 => 'sit_and_reach',
	        20 => 'run_600m',
	        23 => 'pushups',
	        19 => 'dash_50m',
	        21 => 'curlup',
	        18 => 'bmi',
	    ];

	    // 1. Fetch all results for the given school, skip null students
	    $results = DB::table('SeniorTestResults')
	        ->where('SchoolID', $schoolId)
	        ->whereNotNull('StudentID')
	        ->whereNotNull('TermId')
	        ->select(
	            'StudentID', 'SchoolID', 'TermId', 'TestTypeID', 'Score',
	            'height', 'weight', 'BMI', 'created_at'
	        )
	        ->orderBy('created_at')
	        ->get();

	    if ($results->isEmpty()) {
	        return "No records found for school ID: {$schoolId}";
	    }

	    // 2. Group results by Term + Student
	    $grouped = $results->groupBy(function ($row) {
	        return $row->TermId . '-' . $row->StudentID;
	    });

	    $count = 0;

	    foreach ($grouped as $group) {
	        $firstRow = $group->first();
	        $studentId = $firstRow->StudentID;
	        $termId    = $firstRow->TermId;
	        $schoolIDFromRow = $firstRow->SchoolID;

	        $data = [
	            'school_id'  => $schoolIDFromRow,
	            'student_id' => $studentId,
	            'term_id'    => $termId,
	            'updated_at' => now(),
	        ];

	        // 3. Loop through test results for this student-term and convert scores
	        foreach ($group as $row) {
	            if (isset($columns[$row->TestTypeID])) {
	                $col = $columns[$row->TestTypeID];
	                $data[$col] = $this->convertScore($row->TestTypeID, $row->Score);
	            }

	            if ($row->height) {
	                $data['height'] = $row->height . ' cm';
	            }
	            if ($row->weight) {
	                $data['weight'] = $row->weight . ' kg';
	            }
	        }

	        // 4. Insert or update the summary table
	        DB::table('SeniorTestResultsSummary')->updateOrInsert(
	            [
	                'student_id' => $studentId,
	                'term_id'    => $termId,
	                'school_id'  => $schoolIDFromRow,
	            ],
	            array_merge($data, ['created_at' => now()])
	        );

	        $count++;
	    }

	    return "Sync completed successfully. {$count} student summaries updated.";
	}

	/**
	 * Helper function to convert raw scores into display format
	 */
	protected function convertScore($testTypeID, $score)
	{
	    switch ($testTypeID) {
	        case 22: // sit_and_reach
	        	return ($score / 10) . ' cm';
	        case 17:
	        case 23: // pushups
	        case 21: // curlup
	            return intval($score) . ' times';

	        case 20: // run_600m
	            $totalMs = intval($score);
	            $minutes = floor($totalMs / 60000);
	            $seconds = floor(($totalMs % 60000) / 1000);
	            $milliseconds = $totalMs % 1000;
	            return "{$minutes}min {$seconds}sec {$milliseconds}ms";

	        case 16:
	        case 19: // dash_50m
	        	$secWithMs = $score / 1000.0;
                $fmt = number_format($secWithMs, 3, '.', '');
                $trimmed = rtrim(rtrim($fmt, '0'), '.');
                return $trimmed . ' sec';
	        case 18: // bmi
	            return round($score, 2) . ' kg/m²';

	        default:
	            return $score;
	    }
	}


	public function enterTest_bk($schoolId = 2823)
	{
	    $columns = [
	        1  => 'running',
	        2  => 'hopping',
	        3  => 'jumping_landing',
	        4  => 'one_foot_balance',
	        5  => 'skipping',
	        6  => 'dodging',
	        7  => 'catching_receiving_bounce',
	        8  => 'catching_small_ball',
	        9  => 'under_arm_throw',
	        10 => 'over_arm_throw',
	        11 => 'striking_drop_hit',
	        12 => 'dribbling_hands',
	        13 => 'dribbling_feet',
	        14 => 'kicking_ball',
	        15 => 'beam_walk',
	        16 => 'plate_tapping',        // from SeniorTestResults
	        17 => 'flamingo_balance',     // from SeniorTestResults
	        18 => 'bmi'                   // from SeniorTestResults
	    ];

	    $count = 0;

	    /* Part 1: Handle skillreport_skilltype_termtype_mapping (1–15) */
	    
	    $records = DB::table('skillreport_skilltype_termtype_mapping')
	        ->where('school_id', $schoolId)
	        ->where('status', 1)
	        ->select('student_id','school_id','term_master_id as term_id',
	                 'skill_report_id','skill_type_value','created_at')
	        ->orderBy('created_at')
	        ->get();

	    if ($records->isNotEmpty()) {
	        $grouped = $records->groupBy(function ($row) {
	            return $row->term_id . '-' . $row->student_id . '-' . $row->skill_report_id;
	        });

	        foreach ($grouped as $group) {
	            $studentId  = $group->first()->student_id;
	            $schoolId   = $group->first()->school_id;
	            $termId     = $group->first()->term_id;
	            $reportId   = $group->first()->skill_report_id;

	            if (!isset($columns[$reportId]) || $termId === null) {
	                continue;
	            }

	            $column = $columns[$reportId];

	            // count Ys
	            $yesCount = $group->where('skill_type_value', 'Y')->count();
	            $total    = 5;
	            $score    = "{$yesCount} / {$total}";

	            $data = [
	                'school_id'  => $schoolId,
	                'student_id' => $studentId,
	                'term_id'    => $termId,
	                $column      => $score,
	                'updated_at' => now(),
	            ];

	            DB::table('LowerTestResultsSummary')->updateOrInsert(
	                ['student_id' => $studentId, 'term_id' => $termId],
	                array_merge($data, ['created_at' => now()])
	            );

	            $count++;
	        }
	    }


		/*Part 2: Handle SeniorTestResults (16–18)*/
	    $seniorRecords = DB::table('SeniorTestResults')
	        ->where('SchoolID', $schoolId)
	        ->select('StudentID','SchoolID','TermId','TestTypeID','Score','height','weight','created_at')
	        ->orderBy('created_at')
	        ->get();

	    if ($seniorRecords->isNotEmpty()) {
	        foreach ($seniorRecords as $row) {
	            $studentId = $row->StudentID;
	            $schoolId  = $row->SchoolID;
	            $termId    = $row->TermId;
	            $reportId  = $row->TestTypeID;
	            $score     = $row->Score;

	            if (!isset($columns[$reportId]) || $termId === null) {
	                continue;
	            }

	            $column = $columns[$reportId];

	            // custom formatting
	            if ($reportId == 16) {
	                $score = $this->convertScore($reportId, $row->Score);
	            } elseif ($reportId == 17) {
	                $score = $this->convertScore($reportId, $row->Score);
	            } elseif ($reportId == 18) {
	                $score = $this->convertScore($reportId, $row->Score);
	            }

	            $data = [
	                'school_id'  => $schoolId,
	                'student_id' => $studentId,
	                'term_id'    => $termId,
	                $column      => $score,
	                'updated_at' => now(),
	            ];

	            if (!empty($row->height)) {
	                $data['height'] = $row->height . ' cm';
	            }
	            if (!empty($row->weight)) {
	                $data['weight'] = $row->weight . ' kg';
	            }

	            DB::table('LowerTestResultsSummary')->updateOrInsert(
	                ['student_id' => $studentId, 'term_id' => $termId],
	                array_merge($data, ['created_at' => now()])
	            );

	            $count++;
	        }
	    }

	    return "Junior + Senior sync completed successfully. {$count} summary records updated.";
	}

	public function uploadTestData(Request $request, DataTableListService $dataTable){

		$title = "Upload Test Data";
		$userId = Auth::id();
		
		$SchoolId = Session::get('SelectSchoolId') ?? DB::table('school_reference')
		->where('school_user_id',$userId)
		->where('status', 1)
		->value('school_id');

		$skillIds = DB::table('skill_reports')->get();

		$junior = [10, 11, 12, 2, 6, 3];
		$senior = [8, 9, 5, 4, 15, 3];

		$juniorData = DB::table('TestCategoryMaster')
			->join('TestTypeMaster', 'TestTypeMaster.TestCategoryID', '=', 'TestCategoryMaster.TestCategoryID')
			->join('skill_reports', 'skill_reports.TestTypeMasterID', '=', 'TestTypeMaster.TestTypeID')
			->whereIn('TestTypeMaster.TestsApplicable', [1,2])
			->where('TestTypeMaster.TestTypeID', '!=', 1014)
			->whereIn('TestCategoryMaster.TestCategoryID', $junior)
			->select([
				'TestCategoryMaster.TestCategoryID',
				'TestCategoryMaster.TestCategoryName',
				'TestCategoryMaster.TestCategoryImage',
				'TestTypeMaster.TestTypeID',
				'TestTypeMaster.TestTypeName',
				'skill_reports.id as SkillReportID',
				'skill_reports.skill_name',
				'skill_reports.TestTypeMasterID'
			]);

		$seniorData = DB::table('TestCategoryMaster')
			->join('TestTypeMaster', 'TestTypeMaster.TestCategoryID', '=', 'TestCategoryMaster.TestCategoryID')
			->join('skill_reports', 'skill_reports.TestTypeMasterID', '=', 'TestTypeMaster.TestTypeID')
			->where('TestTypeMaster.TestsApplicable', 2)
			->whereIn('TestCategoryMaster.TestCategoryID', $senior)
			->select([
				'TestCategoryMaster.TestCategoryID',
				'TestCategoryMaster.TestCategoryName',
				'TestCategoryMaster.TestCategoryImage',
				'TestTypeMaster.TestTypeID',
				'TestTypeMaster.TestTypeName',
				'skill_reports.id as SkillReportID',
				'skill_reports.skill_name',
				'skill_reports.TestTypeMasterID'
			]);
			
		
		$dataQuery = $juniorData->union($seniorData);
		$orderCategories = array_merge($junior, $senior);

		$combinedDataQuery = DB::query()
			->fromSub($dataQuery, 'combined')
			->orderByRaw('FIELD(TestCategoryID, ' . implode(',', $orderCategories) . ')')->orderBy('SkillReportID');

		$filters = [
			'skills' => function ($combinedDataQuery, $value) {
				$combinedDataQuery->where('SkillReportID', $value);
			},
		];


		$juniorClasses = [1,2,3];
		$seniorclasses = [4,5,6,7,8,9,10,11,12];

		if ($request->ajax()) {
			return $dataTable
				->setQuery($combinedDataQuery)
				->setFilters($filters)
				->setSearchableColumns(['skill_name'])
				->setSortableColumns(['skill_name' => 'skill_name'])
				->enableDefaultOrdering (false)
				->addCustomColumn('downloadTemplate', function ($row) {
					$id = $row->SkillReportID;
					return '<a type="button" href="javascript:void(0);" class="btn btn-primary btn-sm text-light w-40 download-template" 
								data-id="' . $id . '">
								<i class="fa-solid fa-download"></i> Template</a>';
				})
				->addCustomColumn('downloadSample', function ($row) {
					$id = $row->SkillReportID;
					return '<a type="button" href="javascript:void(0);" class="btn btn-success btn-sm text-light w-40 download-sample" 
								data-id="' . $id . '">
								<i class="fa-solid fa-download"></i> Sample</a>';
				})
				->addCustomColumn('classType', function ($row) use ($junior, $senior, $juniorClasses, $seniorclasses) {

					
					if ($row->TestCategoryID == 3) {

						$allClasses = array_merge($juniorClasses, $seniorclasses);
						$badges = '';
						foreach ($allClasses as $class) {
							$badges .= '<span class="badge p-2 m-1"
								style="border: 1px solid #6c757d; font-size: 13px; font-weight: 500;"> Class-'
								. $class .
							'</span>';
						}
						return $badges;
					}

					if (in_array($row->TestCategoryID, $junior)) {
						$classIds = DB::table('class_fitness_tests')
							->join('class', 'class.id', '=', 'class_fitness_tests.class_id')
							->where('class_fitness_tests.skill_id', $row->SkillReportID)
							->pluck('class.name')
							->unique()
							->sort()
							->values()
							->toArray();

						if (empty($classIds)) {
							return '';
						}

						$badges = '';
						foreach ($classIds as $class) {
							$badges .= '<span class="badge p-2 m-1"
								style="border: 1px solid #6c757d; font-size: 13px; font-weight: 500;">' . $class .'</span>';
						}

						return $badges;
					}
					if (in_array($row->TestCategoryID, $senior)) {
						$badges = '';
						foreach ($seniorclasses as $class) {
							$badges .= '<span class="badge p-2 m-1"
								style="border: 1px solid #6c757d; font-size: 13px; font-weight: 500;"> Class-'
								. $class .
							'</span>';
						}
						return $badges;
					}

					return '';
				})

			->render($request);
		}

		$logs = TestImportLog::with('user')
        ->where('user_id', Auth::id())->where('is_active', 'active')
        ->orderBy('created_at', 'desc')
        ->get();
		$TermMasterId = $this->getTermId($SchoolId);
		$TermIds = $this->getCurrentAndPreviousTermIds($SchoolId, (int) $TermMasterId);
        
        $terms = TermMaster::whereIn('id', $TermIds)->get();

		return view('assessor.upload-test-data', compact('title', 'skillIds', 'SchoolId', 'TermMasterId','terms' , 'logs'));
	}

	public function testScoreSample(Request $request) {
		$skillId = $request->skillId;
        $fileName = 'Test_Sample_' . $skillId . '.xlsx';
		$filePath = public_path('downloads/SampleTemplates/' . $fileName);

		if (!file_exists($filePath)) {
			return response()->json([
				'message' => 'Sample file not found for this skill.'
			], 404);
		}

		$headers = [
			'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
		];

		return response()->download($filePath, $fileName, $headers);
    }

	private function getClassesBySkill(int $skillId): array{
		
        if ($skillId >= 1 && $skillId <= 17) {
			return DB::table('class_fitness_tests')
			->where('skill_id', $skillId)
			->pluck('class_id')
			->unique()
			->values()
			->toArray();
        }

        if ($skillId === 18) {
            return range(1, 12);
        }

        return range(4, 12);
    }

	public function downloadTestTemplete(Request $request){
		
        try {
            set_time_limit(0);
            ini_set('memory_limit', '1024M');

            $skillIds = $request->input('skillIds', []);
            $schoolId = $request->schoolId;
            $status   = $request->status;			

			list($academicYear, $term_id) = explode('|', $request->termDetails);

			// echo"<pre>";print_r($academic_year);exit();	

            if (empty($skillIds)) {
                return response()->json(['error' => 'No skills selected'], 400);
            }

            $schoolCode = DB::table('schools')
                ->where('id', $schoolId)
                ->value('school_code');

            if (!$schoolCode) {
                return response()->json(['error' => 'Invalid school'], 404);
            }

            $timestamp = date('d_Hi');

            $skills = DB::table('skill_reports')
                ->whereIn('id', $skillIds)
                ->pluck('skill_name', 'id');

            if (count($skillIds) === 1) {

                $skillId  = $skillIds[0];
                $classIds = $this->getClassesBySkill($skillId);

                $studentIds = DB::table('students')
                    ->where('school_code', $schoolCode)
					->where('academic_year', $academicYear)
                    ->whereIn('class_id', $classIds)
                    ->where('status','!=', 'transfer')
                    ->pluck('id')
                    ->toArray();

                $skillName = $skills[$skillId] ?? 'Unknown Skill';
                $skillName = str_replace('600 meter run/walk', '600 meter run', $skillName);

                $export = new TestScoreTemplete(
                    $studentIds,
                    $skillName,
                    $skillId,
                    $schoolId,
                    $status,
					$term_id
                );

                $fileName = "{$schoolCode}_{$skillName}_{$timestamp}_test_score.xlsx";

                return Excel::download($export, $fileName);
            }

            $zipFileName = "skill_templates_{$timestamp}.zip";
            $zipPath = storage_path("app/{$zipFileName}");

            $zip = new ZipArchive();
            $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

            $studentCache = [];
            $tempFiles = [];

            foreach ($skillIds as $skillId) {

                $classIds = $this->getClassesBySkill($skillId);
                $classKey = implode('-', $classIds);

                if (!isset($studentCache[$classKey])) {
                    $studentCache[$classKey] = DB::table('students')
                        ->where('school_code', $schoolCode)
                        ->where('academic_year', $academicYear)
						->whereIn('class_id', $classIds)
                        ->where('status','!=', 'transfer')
                        ->pluck('id')
                        ->toArray();
                }

                $studentIds = $studentCache[$classKey];

                $skillName = $skills[$skillId] ?? 'Unknown Skill';
                $skillName = str_replace('600 meter run/walk', '600 meter run', $skillName);

                $export = new TestScoreTemplete(
                    $studentIds,
                    $skillName,
                    $skillId,
                    $schoolId,
                    $status,
					$term_id
                );

                $tempFileName = uniqid('skill_', true) . '.xlsx';

                Excel::store(
                    $export,
                    $tempFileName,
                    null,
                    \Maatwebsite\Excel\Excel::XLSX
                );

                $fullPath = storage_path("app/{$tempFileName}");
                $tempFiles[] = $fullPath;

                $zip->addFile(
                    $fullPath,
                    "{$schoolCode}_{$skillName}_{$timestamp}_test_score.xlsx"
                );
            }

            $zip->close();

            foreach ($tempFiles as $file) {
                if (file_exists($file)) {
                    unlink($file);
                }
            }

            return response()
                ->download($zipPath)
                ->deleteFileAfterSend(true);

        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
	
	public function importTestData(Request $request){

		$userId = Auth::user()->id;

		$schoolId = DB::table('school_reference')
			->where('school_user_id', $userId)
			->where('status', 1)
			->value('school_id');

		$schoolCode = DB::table('schools')
			->where('id', $schoolId)
			->value('school_code');
		try {

			$validator = Validator::make($request->all(), [
				'test_score' => [
					'required',
					'file',
					'mimes:xls,xlsx',
					'max:3000',
					new ExcelTestHeaderValidation,
					function ($attribute, $value, $fail) use ($schoolCode) {
						$originalName = $value->getClientOriginalName();

						if (!str_starts_with($originalName, $schoolCode)) {
							$fail("Invalid file name. The file must start with your school code");
						}

						if (!preg_match('/_test_score\.xlsx$/', $originalName)) {
							$fail('Invalid file name. The file name must end with "_test_score.xlsx".');
						}
					}
				],
			]);

			if ($validator->fails()) {
				$errorContent = '<ul style="list-style-type:none">';
				$dynamicTitle = 'Validation Error';

				foreach ($validator->errors()->all() as $error) {
					$errorContent .= "<li>{$error}</li>";

					if (str_contains($error, 'file name')) {
						$dynamicTitle = 'Filename Mismatch';
					} elseif (str_contains($error, 'headers')) {
						$dynamicTitle = 'Template Format Error';
					} elseif (str_contains($error, 'size')) {
						$dynamicTitle = 'File Too Large';
					}
				}

				$errorContent .= '</ul>';

				return response()->json([
					'error' => true,
					'icon' => 'error',
					'title' => $dynamicTitle,
					'summary' => $errorContent
				]);
			}

			$file = $request->file('test_score');
			$action = $request->post('event', 'preview');

			$spreadsheet = IOFactory::load($file->getPathname());
			$sheet = $spreadsheet->getActiveSheet();

			
			list($academicYear, $termMasterId) = explode('|', $request->termDetail);

			$cellValue = trim((string) $sheet->getCell('A1')->getValue());

			[$skillId, $term_id] = array_map(
				'intval',
				explode('|', $cellValue, 2)
			);			

			if($termMasterId != $term_id){
				return response()->json([
					'error' => true,
					'icon' => 'error',
					'title' => 'Invalid Term Selection',
					'summary' => 'Please select the correct term to upload test data.'
				]);
			}
			if (!$skillId) {
				return response()->json([
					'error' => true,
					'icon' => 'error',
					'title' => 'Invalid Template',
					'summary' => 'Skill ID is missing or invalid in the uploaded file.'
				]);
			}

			$highestRow = $sheet->getHighestRow();
			$studentIds = [];

			for ($row = 4; $row <= $highestRow; $row++) {
				$studentId = trim($sheet->getCell('A' . $row)->getValue());
				if ($studentId !== '') {
					$studentIds[] = $studentId;
				}
			}

			$studentIds = array_unique($studentIds);
			$totalStudents = count($studentIds);

			if ($action === 'preview') {
				return response()->json([
					'step' => 'preview',
					'total_students' => $totalStudents
				]);
			}

			if ($skillId >= 1 && $skillId <= 15) {
				$existingCount = DB::table('skillreport_skilltype_termtype_mapping')
					->where('school_id', $schoolId)
					->where('skill_report_id', $skillId)
					->where('term_master_id', $termMasterId)
					->whereIn('student_id', $studentIds)
					->distinct('student_id')
					->count();
			} else {
				$existingCount = DB::table('SeniorTestResults')
					->where('SchoolID', $schoolId)
					->where('TestTypeID', $skillId)
					->where('TermId', $termMasterId)
					->whereIn('StudentID', $studentIds)
					->count();
			}
			// dd($existingCount);

			if ($action === 'import' && $existingCount > 0) {
				return response()->json([
					'step' => 'confirm_override',
					'total_students' => $totalStudents,
					'existing_students' => $existingCount
				]);
			}

			$filename = $file->getClientOriginalName();
			$storedPath = $file->storeAs('import_tests', $filename);
			

			$log = TestImportLog::create([
				'school_id' => $schoolId,
				'user_id' => $userId,
				'file_path' => $storedPath,
				'skill_report_id' => $skillId,
				'status' => 'queued',
				'message' => 'Test data has been queued. Please wait for completion.',
				'is_active' => 'active',
				'started_at' => now(),
			]);

			if ($action) {
				$importData = ($skillId >= 1 && $skillId <= 15)
				? new ImportFMSTestData($schoolId, $action, $userId, $skillId, $termMasterId, $log->id)
				: new ImportFitnessTestData($schoolId, $action, $userId, $skillId, $termMasterId, $log->id);
				
				Excel::import($importData, $file);

				return response()->json([
					'icon' => 'success',
					'title' => 'Import Queued',
					'summary' => 'Test score import queued successfully. Check View History for the upload status.'
				]);
			}

		} catch (\Throwable $e) {
			
			if ($log) {
		        $log->update([
		            'status' => 'failed',
		            'message' => 'Queue dispatch failed: ' . $e->getMessage(),
		            'is_active' => 'inactive',
		            'completed_at' => now(), // if this column exists
		        ]);
		    }

			return response()->json([
				'error' => true,
				'icon' => 'error',
				'title' => 'Error',
				'summary' => 'Imports faileds. Please try again later. ' . $e->getMessage(),
			]);
		} finally {
	        DB::table('test_import_status')->where('school_id', $schoolId)->update(['status' => 'idle', 'updated_at' => now()]);
	    }
	}
	    
	public function downloadTestUploadedFile($logId) {

        $log = TestImportLog::findOrFail($logId);
	    $filePath = $log->file_path; 

	    if (!$filePath || !Storage::disk('local')->exists($filePath)) {
	        abort(404, 'File not found.');
	    }

	    return Storage::disk('local')->download( $filePath, basename($filePath),
	        ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
	    );
    }

	public function downloadTestErrorFile($logId) {

	    $log = TestImportLog::findOrFail($logId);
	    $filePath = $log->error_file; 
		$skillId = $log->skill_report_id;

		$skillName = DB::table('skill_reports')
					->where('id', $skillId)
					->value('skill_name');
		if ($skillName == '600 meter run/walk') {
			$skillName = '600 meter run';
		}

	    $fileName = pathinfo($filePath, PATHINFO_FILENAME);

	    if (!$filePath || !Storage::disk('local')->exists($filePath)) {
	        abort(404, 'File not found.');
	    }
	    $jsonData = json_decode(Storage::disk('local')->get($filePath), true);

	    if (!is_array($jsonData)) {
	        abort(500, 'Invalid JSON data.');
	    }

	    return Excel::download(new ExportTestImproperData($jsonData, $skillId, $skillName), $fileName . '.xlsx');
	}
	
	
	public function SubmitModifiedPushUpRecord(Request $request) 
	{
		

		$alldata = $request->all();
		
		$userId  = \Auth::id();
		
		if(Session::get('SelectSchoolId')) 	{	
			$SchoolId = Session::get('SelectSchoolId');
			
		}else {			
			$SchoolTrainers = DB::table('school_trainers')
			->join('schools','schools.id','=','school_trainers.school_id')
			->select('schools.school_name','schools.id','schools.logo')
			->where('school_trainers.trainer_id',$userId)->where('school_trainers.status', 1)->get();
			$SchoolId = $SchoolTrainers[0]->id;		  	
		}		
		
		$TermMasterId =  $this->getTermId($SchoolId);

		$student = Sstudent::where('id',$alldata['student_id'])->select('gender','dob')->first();
		$dob = Carbon::parse($student->dob);
		$studentAge = $dob->age;
		$studentGender = $student->gender;
		$ageGender = $studentAge . strtolower(substr($studentGender, 0, 1));

		if($alldata['total_modified_push_up'] !='') {
				
	
			$Result = new SeniorTestResult();
			
			$Result->SchoolID     = $alldata['SchoolId'];
			$Result->StudentID    = $alldata['student_id'];
			$Result->TermId       = $TermMasterId;
			$Result->TestTypeID   = $alldata['skillReportId'];
			$Result->Score   	  = $alldata['total_modified_push_up'];
			$Result->created_at   = now();
			$Result->CreatedBy    = $userId;
			$Result->updated_at   = now();
			$Result->ModifiedBy   = $userId;
			$Result->wingspan       = $alldata['total_modified_push_up'];
			$Result->save();
		
			$message = $this->TestMessage($alldata['student_id'],$alldata['skillReportId']);
			return response()->json(['success' => true,'message' => $message]);
		} else {
			return response()->json(['success' => false,'message' => 'Something went wrong.']);
		}
	   
	   
    }
	
	
	public function SubmitModifiedCurlUpRecord(Request $request)  {
   
		$alldata = $request->all();
		
		$userId  = \Auth::id();
		
		if(Session::get('SelectSchoolId')) 	{	
			$SchoolId = Session::get('SelectSchoolId');
			
		}else {			
			$SchoolTrainers = DB::table('school_trainers')
			->join('schools','schools.id','=','school_trainers.school_id')
			->select('schools.school_name','schools.id','schools.logo')
			->where('school_trainers.trainer_id',$userId)->where('school_trainers.status', 1)->get();
			$SchoolId = $SchoolTrainers[0]->id;		  	
		}		
		
		$TermMasterId =  $this->getTermId($SchoolId);

		$student = Sstudent::where('id',$alldata['student_id'])->select('gender','dob')->first();
		$dob = Carbon::parse($student->dob);
		$studentAge = $dob->age;
		$studentGender = $student->gender;
		$ageGender = $studentAge . strtolower(substr($studentGender, 0, 1));

		if($alldata['total_modified_curl_up'] !='') {
				
	
			$Result = new SeniorTestResult();
			
			$Result->SchoolID     = $alldata['SchoolId'];
			$Result->StudentID    = $alldata['student_id'];
			$Result->TermId       = $TermMasterId;
			$Result->TestTypeID   = $alldata['skillReportId'];
			$Result->Score   	  = $alldata['total_modified_curl_up'];
			$Result->created_at   = now();
			$Result->CreatedBy    = $userId;
			$Result->updated_at   = now();
			$Result->ModifiedBy   = $userId;
			$Result->wingspan       = $alldata['total_modified_curl_up'];
			$Result->save();
		
			$message = $this->TestMessage($alldata['student_id'],$alldata['skillReportId']);
			return response()->json(['success' => true,'message' => $message]);
		} else {
			return response()->json(['success' => false,'message' => 'Something went wrong.']);
		}
	   
	   
    }
	
}