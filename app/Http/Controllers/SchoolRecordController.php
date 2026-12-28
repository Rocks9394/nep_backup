<?php

namespace App\Http\Controllers;
ini_set('memory_limit','1024M');
use Illuminate\Http\Request;

use App\Models\Sclass;
use App\Models\Teachingthrough;
use App\Models\School;
use App\Models\Activity;
use App\Models\Report;
use DB;
use Response;
use Validator;
use Redirect;
use paginate;
use App\Models\User;
use App\Models\SchoolTrainer;
use Artisan;
use DataTables;
use Carbon\Carbon;
use Auth;
use App\Helpers\Helper;
use App\Models\Sstudent;
use App\Models\ScustomClass;
use App\Models\Region;
use App\Models\Board;
use App\Models\StudentImportLog;
use Session;
use Illuminate\Support\Facades\Cookie;
use App\Models\SkillReportSkillTypeTermTypeMapping;
use Dompdf\Dompdf;
use ZipArchive;
use Illuminate\Support\Facades\Storage;
use PDF;
use App\Rules\ExcelHeaderValidation;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\ImportStudentProfile;
use App\Exports\ExportImproperData;
use App\Exports\ExportStudentProfile;
use App\Jobs\PromoteStudentsByIdsJob;
use App\Models\Sport; 
use App\Models\ViewDart;
use App\Models\Teacher;
use App\Notifications\TrainerSchoolMappingStatusChanged;
use App\Models\State;
use App\Models\District;

use App\Contracts\EmailServiceInterface;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;
use App\Models\Usermeta;
use App\Models\TermMaster;
use App\Jobs\ProcessStudentImport;
use App\Traits\ReportHelperTrait;
use PhpOffice\PhpSpreadsheet\Shared\Date;


use App\Exports\StudentsCredentialsExport;
use App\Exports\SchoolAdminCredentials;
use App\Exports\TrainerCredentials;
use App\Models\DashboardModule;
use App\Services\DataTableListService;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Helpers\AuditHelper;

class SchoolRecordController extends Controller
{
	use ReportHelperTrait;
	
	public function __construct()
	{
        $this->middleware('auth:web');
    }


    public function SchoolDashboard()  {
		
		$dates = Helper::LastTwoDates();
		#echo "<pre>";
		#print_r($dates);
		$fromDate = $dates[1];
		$toDate   = $dates[0];
		#die('---change the detail----');
    	$userId  = Auth::user()->id;
		$role_id =  \Auth::user()->role_id;
	
		$schoolId = 0;
		
		if($role_id == 4 || $role_id == 2)
		{
			$schoolId = DB::table('school_reference')->where('school_user_id',$userId)->where('status', 1)->value('school_id');
			Session::put('SelectSchoolId',$schoolId);
			//die('--you are not a teacher. teacher can only access--');
		}
		else
		{
			die('--you dont have access for this panel. sorry for inconvenation--');
		}
		
		
		

		$SchoolData = [];
		$SchoolData['students'] = $students = DB::table('schools')
			->join('students', 'students.school_id', '=' , 'schools.id') 
			->select('schools.id as schools_id', 'students.id as student_id', 'students.gender', 'students.class_id' ,'students.section_id')
			->where('schools.id', $schoolId)
			// ->where('students.status','<>','transfer')
			->where('academic_year', '2026-2027')
			->get();


		$SchoolData['activeSession'] =  $activeSession = DB::table('schools')
			->select(
				'schools.id as schools_id',
				'school_trainers.trainer_id',
				'reports.custom_class_id',
				'reports.date',
				'reports.activity_id',
				'reports.skill_area_id',
				'reports.skill_sports_id',
				'users.name as TrainerName'
			)
			->join('school_trainers','school_trainers.school_id','=','schools.id')
			->join('reports','reports.submitted_by','=','school_trainers.trainer_id')
			->join('users', 'users.id' ,'=' , 'school_trainers.trainer_id')
			->where('school_trainers.status' , 1)
			->where('schools.id', $schoolId)
			->groupBy('schools_id','school_trainers.trainer_id','reports.custom_class_id','reports.period', 'reports.date', 'reports.activity_id','reports.skill_area_id','reports.skill_sports_id','TrainerName')
			//->distinct()
			->get();

	
		$trainerActivities = [];
		foreach ($activeSession as $session) 
		{
		    $trainerId = $session->trainer_id;
		    $date = $session->date;

		    if (!isset($trainerActivities[$trainerId])) 
			{
		        $trainerActivities[$trainerId] = [
		            'trainer_id' => $trainerId,
		            'total_activities' => 0,
		            'days_active' => [],
		            'TrainerName' => $session->TrainerName,
		        ];
		    }

		    $trainerActivities[$trainerId]['total_activities']++;
		    $trainerActivities[$trainerId]['days_active'][$date] = true;
		}

		foreach ($trainerActivities as &$data) {
		    $data['days_active'] = count($data['days_active']);
		}

		
		
		$SchoolData['Classes'] = $classes = DB::table('schools')
			->select('schools.id as schools_id', 'custom_classes.id as custom_class_id' ,'custom_classes.class_id','custom_classes.section',

				DB::raw("CASE 
                    WHEN custom_classes.nomenclature IS NOT NULL AND custom_classes.nomenclature <> '' 
                    THEN custom_classes.nomenclature 
                    ELSE class.name 
                 END AS class"),

				// 'class.name as class',

				'students.id','students.gender')
			->join('custom_classes','custom_classes.school_id', '=' , 'schools.id')
			->join('class','class.id', '=' , 'custom_classes.class_id')
			->join('students','students.custom_class_id','=' ,'custom_classes.id')
			->where('students.school_id', $schoolId)
			->where('schools.id', $schoolId)
			->where('students.status','active')
			->get();
			
			

		
		$classData = [];
		foreach ($SchoolData['Classes'] as $row) {
		    $classKey = $row->class_id . '-' . $row->section;

		    if (!isset($classData[$classKey])) 
			{
		        $classData[$classKey] = [
		        	'class_id' => $row->class_id,
		            'class' => $row->class,
		            'section' => $row->section,
		            'total_students' => 0,
		            'total_boys' => 0,
		            'total_girls' => 0,
		            'custom_class_id' => $row->custom_class_id,
		        ];
		    }

		    $classData[$classKey]['total_students']++;
		    if ($row->gender == 'Male') {
		        $classData[$classKey]['total_boys']++;
		    } elseif ($row->gender == 'Female') {
		        $classData[$classKey]['total_girls']++;
		    }
		}

		$customOrder = [
		    'Pre-Nursery' => 1,
		    'Nursery'     => 2,
		    'LKG'         => 3,
		    'UKG'         => 4,
		];

		/*uasort($classData, function ($a, $b) use ($customOrder) {
		    $aWeight = $customOrder[$a['class']] ?? 100 + (int)$a['class_id'];
		    $bWeight = $customOrder[$b['class']] ?? 100 + (int)$b['class_id'];

		    // If weights are equal, sort by section
		    if ($aWeight === $bWeight) {
		        return strcmp($a['section'], $b['section']);
		    }

		    return $aWeight <=> $bWeight;
		});*/
		
		/*$SchoolData['lastReports'] = $lastReports = DB::table('schools')
		->select('schools.id as schools_id','reports.id as report_id', 'reports.custom_class_id', 'reports.date','reports.activity_id','activity.title')
		->join('school_trainers', 'school_trainers.school_id', '=', 'schools.id')
		->join('reports', 'reports.submitted_by', '=', 'school_trainers.trainer_id')
		->join('activity','activity.id', '=', 'reports.activity_id')
		->where('school_trainers.status', 1)
		->where('schools.id', $schoolId)
		->groupBy('schools_id','reports.custom_class_id', 'reports.date','reports.activity_id','activity.title','report_id')
		//->orderBy('reports.date', 'asc')
		->take(7)
		->get();*/
		
		
	/*	$latestActivity = DB::select("WITH ranked_reports AS (SELECT r.*, ROW_NUMBER() OVER (PARTITION BY r.date, r.activity_id ORDER BY STR_TO_DATE(r.date, '%d/%m/%Y') DESC, r.created_at DESC) as row_num FROM reports r)
SELECT r.id, r.date, a.title AS activity_name, r.created_at, r.updated_at
FROM ranked_reports r JOIN activity a ON r.activity_id = a.id WHERE r.row_num = 1
ORDER BY r.date DESC, r.created_at DESC LIMIT 7;
");*/


	$latestActivity = DB::table('reports')
		->select(
			'reports.date',
			'reports.custom_class_id',
			'reports.period',
			'reports.activity_id',
			'reports.submitted_by',
			'activity.title as activity_title',
			'users.name as submitted_by_name',
			'class.name as class_by_name'
		)
		->join('activity', 'activity.id', '=', 'reports.activity_id')
		->join('users', 'users.id', '=', 'reports.submitted_by')
		->join('class', 'class.id', '=', 'reports.class_id')
		->where('reports.school_id', $schoolId)
		->whereBetween('reports.date', [$fromDate,$toDate])
		->groupBy('reports.date', 'reports.custom_class_id', 'reports.period', 'reports.activity_id', 'reports.submitted_by','reports.class_id')
		->orderBy('reports.date', 'desc')
		->get();
		
		// echo "<pre>"; print_r($toDate);exit();

		/*
		$SchoolData['lastReports'] = $lastReports = DB::table('schools')
		->select('schools.id as schools_id',
			'school_trainers.trainer_id as trainer_id',
			'activity.title',
			'reports_unique.custom_class_id',
			'reports_unique.activity_id',
			 'reports_unique.date',
			'reports_unique.period',
		
			// DB::raw("DATE_FORMAT(reports_unique.date, '%d/%m/%Y') as formatted_date"),
			DB::raw("CONCAT(class.name , '-' ,  custom_classes.section) as class_name "),
			DB::raw("COUNT(reports_unique.id) as total_students_attended"),
		)

		->join('school_trainers', 'school_trainers.school_id', '=', 'schools.id')
		->join(DB::raw('(
	    	SELECT DISTINCT id,school_id,class_id,custom_class_id,period,date,skill_area_id,skill_sports_id,technique_id,activity_id,student_id,level,submitted_by ,status  FROM reports) AS reports_unique'), function($join) {
	        $join->on('reports_unique.submitted_by', '=', 'school_trainers.trainer_id');
	    })

		->join('custom_classes','custom_classes.id','=','reports_unique.custom_class_id')
		->join('class','class.id','=','custom_classes.class_id')

		->join('activity','activity.id','=','reports_unique.activity_id')

		->where('school_trainers.status', 1)
		->where('schools.id', $schoolId)

		->groupBy('schools_id',
			'trainer_id',
			// 'class.name',
			'reports_unique.custom_class_id',
			'reports_unique.activity_id',
			'activity.title',
			'reports_unique.date','reports_unique.period','reports_unique.id'
		)
		->orderBy('reports_unique.id', 'desc')
        ->take(10)
		->get();
		*/

		
		$PEActivityCount =  $activeSession = DB::table('schools')
		->select(
			'schools.id as schools_id',
			'reports.class_id',
			'reports.activity_id',
			'reports.skill_area_id',
			'reports.skill_sports_id',
			'skillareas.name as skillname'
		)
		->join('reports','reports.school_id','=','schools.id')
		->join('skillareas','skillareas.id','=','reports.skill_area_id')
		->where('schools.id', $schoolId)
		->groupBy('schools_id','reports.class_id', 'reports.activity_id','reports.skill_area_id','reports.skill_sports_id')
		->get();


		$SchoolUserId  =  \Auth::id();
		$schoolId = DB::table('school_reference') ->where('school_user_id', $SchoolUserId)->where('status', 1)->value('school_id');
		$school = School::findOrFail($schoolId);
		$schoolSportsCount = $school->sports->count();
		
		
		#echo "<pre>";
		#print_r($SchoolData);
		#die('----');
	
		
    	$title = 'Dashboard';
    	return view('school.dashboard', compact('title','SchoolData','classData','trainerActivities', 'latestActivity', 'PEActivityCount','schoolSportsCount')); 
    }


	// 02-Apr-2026 school profile update function 

	public function viewProfile() {

        $title = 'Update Profile'; 
		$board_list  = Board::orderBy('boardname', 'asc')->get(); 
        $regions     = Region::orderBy('name', 'asc')->get(); 
        $states      = State::orderBy('name','asc')->get();
		$districts = DB::table('districts')->get();
    	$userId  = Auth::user()->id;

    	$schoolData = DB::table('school_reference')
    		->select(
    			'users.id as user_id',
    			'schools.id as id',
    			'schools.board',
    			'schools.school_code',
    			'schools.region',
    			'schools.state',
    			'schools.district',
    			'schools.city',
    			'schools.school_name',
    			'schools.school_email as s_email',
    			'schools.logo',
				'schools.school_url',
    			'schools.address as s_address',
				'schools.shift',

    			'schools.principal_phone as s_contact',

    			'schools.school_principal as p_name',
    			'users.email as p_email',
    			'users.phone as p_contact',
    			'users.position as p_designation',
    			'users.gender as p_gender',
    			'usermetas.signature',
				'users.profile_picture',
    			'usermetas.hod_sign',
    			'usermetas.shortinfo'
    		)

    		->join('users','users.id','=', 'school_reference.school_user_id')
    		->join('schools','schools.id','=', 'school_reference.school_id')
			->join('usermetas', 'usermetas.user_id', '=', 'users.id')
    		->where('users.status', 1)
			->where('users.id', $userId)
    		->first();

			$year = date('Y');
			$month = date('m');
			$today = Carbon::now()->toDateTimeString();

			if ($month < 4) {
				$academicYear = ($year - 1) . '-' . $year;
			} else {
				$academicYear = $year . '-' . ($year + 1);
			}

			$hod = json_decode($schoolData->shortinfo, true);

			$terms = DB::table('term_masters')
				->select('id', 'term_name', 'academic_year','academic_year_start','academic_year_end', 'term_start_date', 'term_end_date')
				->where('school_id', $schoolData->id)
				->where('is_active', '1')
				->where('academic_year', $academicYear)
				->get();

		return view('school.profile.index', compact('title','board_list','regions','states', 'districts', 'schoolData', 'academicYear', 'terms', 'hod'));
    }


    /* 08-APR-2026 updated code */
    public function updateProfile(Request $request, $id) {
		
		$request->validate([
			'region' => 'nullable',
			'state' => 'nullable',
			'district' => 'nullable',
			'city' => 'nullable|string',

			'school_code' => 'required|string|max:100',
			'school_name' => 'required|string|max:255',
			'school_shift' => 'nullable',
			'school_email' => 'nullable|email',
			'school_contact' => 'nullable|digits:10',
			'school_url' => 'nullable|string',
			'school_address' => 'required|string',			
			'principalName' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z]+\.?(?:[ .\'][a-zA-Z]+)*$/'],
			'principalEmail' => 'required|email:rfc,dns',
			'schoolAdminDesignation' => 'required',
			'gender' => 'required',
			'principal_contact' => 'nullable|string',

			'hodName' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z]+\.?(?:[ .\'][a-zA-Z]+)*$/'],
			'hodEmail' => 'nullable|email:rfc,dns',
			'hodContact' => 'nullable|digits:10',

			'school_logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|no_jfif|max:1024',
			'principal_signature' => 'nullable|file|image|mimes:jpg,jpeg,png,webp|no_jfif|max:300',
			'hod_signature' => 'nullable|file|image|mimes:jpg,jpeg,png,webp|no_jfif|max:300',
			'profilePicture' => 'nullable|file|image|mimes:jpg,jpeg,png,webp|max:1024',

			// 'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/']

		],[
			'principal_signature.max' => 'The principal\'s signature must not exceed 300KB.',
			'hod_signature.max' => 'The HOD\'s signature must not exceed 300KB.',
			'school_logo.max' => 'School logo size must be less than 1MB',
			'profilePicture.max' => 'Profile image must be smaller than 1MB',
			'*.no_jfif' => 'JFIF images are not allowed.',
		]);
		

		if (isset($request->state) && !empty($request->state)) {
			list($stateId, $stateName) = explode('|', $request->state);
		} else {
			$stateId = $stateName = null;
		}

		$districts = DB::table('districts')->where('id', $request->district)->value('name');

		$hodDetails = json_encode([
			'name'    => $request->hodName,
			'email'   => $request->hodEmail,
			'contact' => $request->hodContact,
		]);
	
		$academicYear = $request->input('academic_year');
		$academicYearStart = Carbon::parse($request->input('academic_year_start'))->startOfDay();
		$academicYearEnd = Carbon::parse($request->input('academic_year_end'))->endOfDay();
		$termsInput   = $request->input('terms', []);
		
		// echo"<pre>";print_r($termsInput);exit();

		foreach ($termsInput as $termData) {

			if (empty($termData['end_date'])) {
				continue;
			}

			$termName  = $termData['term_name'];
			$startDate = Carbon::parse($termData['start_date'])->startOfDay();
			$endDate   = Carbon::parse($termData['end_date'])->endOfDay();

			$term = TermMaster::where('academic_year', $academicYear)
				->where('school_id', $id)
				->where('term_name', $termName)
				->where('term_start_date', $startDate)
				->first();

			if ($term) {
				$term->term_name 			= $termName;
				$term->academic_year 		= $academicYear;
				$term->academic_year_start 	= $academicYearStart;
				$term->academic_year_end 	= $academicYearEnd;
				$term->term_end_date 		= $endDate;
				$term->save();
			} else {
				TermMaster::create([
					'school_id'		  		=> $id,
					'term_name'       		=> $termName,
					'academic_year'   		=> $academicYear,
					'academic_year_start' 	=> $academicYearStart,
					'academic_year_end' 	=> $academicYearEnd,
					'term_start_date' 		=> $startDate,
					'term_end_date'   		=> $endDate,
					'is_active'		  		=> '1',
					'camp_type'		  		=> '1',

				]);
			}
		}
		
        DB::table('schools')->where('id', $id)->update([
            // 'school_name'     => $request->school_name,
            'school_email'    => $request->school_email,
            'principal_phone'    => $request->school_phone,
            'school_url'      => $request->school_url,
            'address'         => $request->school_address,

            'region'          => $request->region,
            'state'           => $stateName,
            'district'        => $districts,
            'city'            => $request->city,
            'school_principal'=> $request->principalName,
            'shift'         => $request->school_shift,
        ]);


        $userId = Auth::user()->id;
        DB::table('users')->where('id', $userId)->update([
        	'name'     => $request->principalName,
            'email'    => $request->principalEmail,
            'phone'    => $request->principal_contact,
            'position' => $request->schoolAdminDesignation,
			'updated_at' => Now(),
        ]);

   
   		DB::table('usermetas')
        ->where('user_id', $userId)->update([
            'school_id' 	=> $id,
            'school_name' 	=> $request->school_name,
            'gender'    	=> $request->gender,
            'dob'           => $request->dob ?? '',
			'shortinfo'		=> $hodDetails,
			'updated_at' => Now()
        ]);


        if ($request->hasFile('school_logo')) {
            $logo_path = $this->resizeAndSaveImage($request->file('school_logo'), 100, 'logos' , $id);
            DB::table('schools')->where('id', $id)->update([
	            'logo' => $logo_path,
	        ]);
        }

        if ($request->hasFile('profilePicture')) {
            $imagePath = Helper::resizeAndSaveImage($request->file('profilePicture'), 100, 'profilePictures/users' , $userId);
			DB::table('users')->where('id', $userId)->update([
	            'profile_picture' => $imagePath,
	        ]);
        }

        if ($request->hasFile('principal_signature')) {
            $signaturePath = $this->resizeAndSaveImage($request->file('principal_signature'), 100, 'signatures' , $id);
            DB::table('usermetas')->where('user_id', $userId)->update([
	            'signature' => $signaturePath,
	        ]);
        }
		if ($request->hasFile('hod_signature')) {
			$signaturePath = $this->resizeAndSaveImage($request->file('hod_signature'), 100, 'hod-signatures' , $id);
			
            DB::table('usermetas')->where('user_id', $userId)->update([
	            'hod_sign' => $signaturePath,
	        ]);
        }

		return redirect()->route('update.profile')->with([
			'success' => 'School Records updated successfully.',
			'clearForm' => true
		]);
    }

	private function resizeAndSaveImage($file, $height, $folder, $id){	
		$path = public_path("assets/uploads/{$folder}/");		
		if (!file_exists($path)) {
			mkdir($path, 0777, true);
		}

		foreach (glob($path . $id . '_*') as $oldImage) {
			if (is_file($oldImage)) {
				unlink($oldImage);
			}
		}

		$extension = strtolower($file->getClientOriginalExtension());
		$timestamp = date('Ymd_His');
		$filename = $id . '_picture_' . $timestamp . '.' . $extension;
		$destination = $path . $filename;

		// echo "<pre>"; print_r($destination);exit();

		switch ($extension) {
			case 'jpg':
			case 'jpeg':
				$src = imagecreatefromjpeg($file->getRealPath());
				break;
			case 'png':
				$src = imagecreatefrompng($file->getRealPath());
				break;
			case 'webp':
				$src = imagecreatefromwebp($file->getRealPath());
				break;
			default:
				throw new \Exception("Unsupported file type: $extension");
		}


		$origWidth = imagesx($src);
		$origHeight = imagesy($src);

		$width = intval(($height / $origHeight) * $origWidth);

		$dst = imagecreatetruecolor($width, $height);

		if (in_array($extension, ['png', 'webp'])) {
			imagealphablending($dst, false);
			imagesavealpha($dst, true);
			$transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
			imagefilledrectangle($dst, 0, 0, $width, $height, $transparent);
		}

		imagecopyresampled($dst, $src, 0, 0, 0, 0, $width, $height, $origWidth, $origHeight);

		switch ($extension) {
			case 'jpg':
			case 'jpeg':
				imagejpeg($dst, $destination, 80);
				break;
			case 'png':
				imagepng($dst, $destination, 6);
				break;
			case 'webp':
				imagewebp($dst, $destination, 80);
				break;
		}

		imagedestroy($src);
		imagedestroy($dst);

		return $filename;
	}

   
    public function getReport(Request $request){
		
		#die('---kuch toh log khage----');

    	if($request->ajax()){
			
			
			$SchoolUserId  =  \Auth::id();
			
			$school_id = DB::table('school_reference')->where('school_user_id',$SchoolUserId)->where('status', 1)->value('school_id');
			

    		$formData = $request->all();

    		$trainer_id = $formData['trainer_id'] ?? '';
			$class      = $formData['custom_class_id'] ?? '';

			$class_parts = explode("-", $class);
			$class_id = $class_parts[0] ?? '';
			$section_id = $class_parts[1] ?? '';

			$from_date = $formData['from_date'];   
			$to_date = $formData['to_date'];
			
			#echo $from_date;
			#echo "<br>";
			#echo $to_date;
			#die('---change the data---');			

    		
			$query = Report::with(['trainer','level','customClass','class','skillArea','sport','technique','activity'])
			   // ->whereRaw("STR_TO_DATE(date, '%d/%m/%Y') >= '$from_date'")
			   // ->whereRaw("STR_TO_DATE(date, '%d/%m/%Y') <= '$to_date'")
				->whereBetween('date', [$from_date, $to_date]);
				
				
				
				
				

			if (!empty($trainer_id)) {
			    if (!empty($class)) {
			        $reports = $query->where('submitted_by', $trainer_id)->where('class_id', $class_id)->where('custom_class_id', $section_id)->get();
			    } else {
			        $reports = $query->where('submitted_by', $trainer_id)->get();
			    }
			} else {
			    if (!empty($class)) {
			        $reports = $query->where('class_id', $class_id)->where('custom_class_id', $section_id)->get();
			    } else {
			        $reports = $query->get();
			    }
			}

            foreach ($reports as $report) {

            	$present = Report::where('submitted_by', $report->submitted_by)->where('period', $report->period)
	        		->where('custom_class_id', $report->custom_class_id)
	        		->where('activity_id', $report->activity_id)	
	        		->where('level', '<>', 0)
	        		->count();

			    $absent = Report::where('submitted_by', $report->submitted_by)->where('period', $report->period)
		        	->where('custom_class_id', $report->custom_class_id)
		        	->where('activity_id', $report->activity_id)
		        	->where('level', '=', 0)->count();
				        	    		
			    $report->present = $present;  
			    $report->absent = $absent;    		
			    $report->class_name = $report->customClass->class->name;
			    $report->class_section = $report->customClass->section;
			}
  

    		$responseData = [
		        'success' => true,
		        'data' => $reports,
		    ];

		    return response()->json($responseData);
    	}
    }
    

    /**
     * 16-03-2026
     * Manage students.
     * */

	public function ManageStudents(Request $request){
   
    	$userId = Auth::user()->id;

		$schoolId = DB::table('school_reference')->where('school_user_id',$userId)->where('status', 1)->value('school_id');
		$data = ScustomClass::where('school_id', $schoolId)->select('class_id','section')->get()->toArray();
		$customClass1 = array();

		foreach($data as $value){

			$class = $value['class_id'];
			$section = $value['section'];

			if(!isset($customClass1[$class])){
				$customClass1[$class] = [];
			}

			$customClass1[$class][] = $section;
		}


		$school = School::find($schoolId);
		$classList = $school->getClasses;
		foreach ($classList as $class) {

		    $originalClass = Sclass::where('id', $class->class_id)->orderBy('orders')->first();
		    $class->name = !empty($class->nomenclature) 
		        ? $class->nomenclature 
		        : ($originalClass ? $originalClass->name : null);
			$class->orders = optional($originalClass)->orders;
		}

		$classList = $classList->sortBy('orders')->values();
		
		// echo "<pre>"; print_r($classList);exit();

		$classList->prepend((object)[
	        'class_id' => '',
	        'name' => 'Select Class',
	        'section' => ''
	    ]);


		$year = date('Y');
        $month = date('m');
		$academicYear = ($month >= 4)
			? $year . '-' . ($year + 1)
			: ($year - 1) . '-' . $year;

			[$startYear, $endYear] = explode('-', $academicYear);
			$previousAcademicYear = ($startYear - 1) . '-' . ($endYear - 1);

		if ($request->filled('academic_year')) {
			$selectedYear = $request->academic_year;
		} else {

			$hasPreviousYearData = DB::table('students')
				->where('school_code', $school->school_code)
				->where('academic_year', $previousAcademicYear)
				->exists();
				
			// $selectedYear = $hasPreviousYearData
			// 	? $previousAcademicYear
			// 	: $academicYear;

			$selectedYear = $academicYear;
		}

		$classes = DB::table('schools')
			->select('class.id','class.name as className', 'nomenclature')
			->join('custom_classes' ,'custom_classes.school_id' ,'=' ,'schools.id')
			->join('class','class.id','=','custom_classes.class_id')
			->where('schools.id' ,$schoolId )
			->where('class.status' , 1 )
			->groupBy('class.id','class.name','nomenclature')
			->orderBY('class.orders')
			->get();

		//echo "<pre>"; print_r($classes);exit();

		$studentsQuery = DB::table('schools')
		->join('students', 'students.school_id', '=' , 'schools.id')
		->leftJoin('student_rpwd_mapping', 'student_rpwd_mapping.student_id', '=', 'students.id')
		->leftJoin('class', 'students.class_id', '=', 'class.id')
    	->leftJoin('custom_classes', 'students.custom_class_id', '=', 'custom_classes.id')
		->select(
			'schools.id as schools_id',
			'schools.school_code as school_code',
			'students.id as student_id',
			'students.student_uid as admissionnumber',
			'students.student_name as student_name',
			'students.gender',
			'students.class_id',
			'students.section_id',
			'students.custom_class_id',
			'students.dob',
			'students.email_id',
			'students.rollno',
			'students.status',
			'students.is_pwd',
			'student_rpwd_mapping.pwd_type_id',
			'student_rpwd_mapping.anthropo_ht_id',
			'student_rpwd_mapping.anthropo_wt_id',
			'students.created_at',
			'students.academic_year',
			'students.apaarId',
			'students.email_flag',
			DB::raw("CASE 
                    WHEN custom_classes.nomenclature IS NOT NULL AND custom_classes.nomenclature <> '' 
                    THEN custom_classes.nomenclature 
                    ELSE class.name 
                 END AS display_classname"),
        	'custom_classes.section',

        	DB::raw("TIMESTAMPDIFF(YEAR, students.dob, CURDATE()) AS age"),
		
			DB::raw("
		        CASE 
		            WHEN 
		                (
		                    (students.class_id = 1 AND TIMESTAMPDIFF(YEAR, students.dob, CURDATE()) BETWEEN 4 AND 9) OR
		                    (students.class_id = 2 AND TIMESTAMPDIFF(YEAR, students.dob, CURDATE()) BETWEEN 5 AND 10) OR
		                    (students.class_id = 3 AND TIMESTAMPDIFF(YEAR, students.dob, CURDATE()) BETWEEN 6 AND 11) OR
		                    (students.class_id = 4 AND TIMESTAMPDIFF(YEAR, students.dob, CURDATE()) BETWEEN 7 AND 12) OR
		                    (students.class_id = 5 AND TIMESTAMPDIFF(YEAR, students.dob, CURDATE()) BETWEEN 8 AND 13) OR
		                    (students.class_id = 6 AND TIMESTAMPDIFF(YEAR, students.dob, CURDATE()) BETWEEN 9 AND 14) OR
		                    (students.class_id = 7 AND TIMESTAMPDIFF(YEAR, students.dob, CURDATE()) BETWEEN 10 AND 15) OR
		                    (students.class_id = 8 AND TIMESTAMPDIFF(YEAR, students.dob, CURDATE()) BETWEEN 11 AND 16) OR
		                    (students.class_id = 9 AND TIMESTAMPDIFF(YEAR, students.dob, CURDATE()) BETWEEN 12 AND 17) OR
		                    (students.class_id = 10 AND TIMESTAMPDIFF(YEAR, students.dob, CURDATE()) BETWEEN 13 AND 18) OR
		                    (students.class_id = 11 AND TIMESTAMPDIFF(YEAR, students.dob, CURDATE()) BETWEEN 14 AND 19) OR
		                    (students.class_id = 12 AND TIMESTAMPDIFF(YEAR, students.dob, CURDATE()) BETWEEN 15 AND 20)
		                )
		            THEN 1
		            ELSE 0
		        END AS isValidAge
		    ")
		)
		// ->orderBy('students.class_id')
		->orderBy('class.orders')
		->orderBy('students.section_id')
		->where('students.school_code', $school->school_code);

		$emailGroups = (clone $studentsQuery)
		->where('students.academic_year', $academicYear)
		->where('students.email_flag', '0')
		->get()
		->groupBy('email_id');

		$studentsDetails1 = (clone $studentsQuery)->get();
		$emailCounts = $studentsDetails1->groupBy('email_id')->map->count();

		if ($request->filled('academic_year')) {
			$studentsQuery->where('students.academic_year', $request->academic_year);
		} else {
			$studentsQuery->where('students.academic_year', $selectedYear);
		}
		
		if ($request->filled('class_id')) {
			$studentsQuery->where('students.class_id', $request->class_id);
		}

		if ($request->filled('section_id')) {
			$studentsQuery->where('students.section_id', $request->section_id);
		}

        if ($request->filled('status')) {
			$status = $request->input('status');
			if ($status === 'all') {
				$studentsQuery->whereIn('students.status', ['active', 'transfer', 'promoted', 'failed',]);
			}else{
				$studentsQuery->where('students.status', $status);			
			}
	    }
		// for physically disabled
		// if ($request->filled('is_pwd')) {
		// 	$studentsQuery->where('students.is_pwd', $request->input('is_pwd'));
		// }

		$studentsDetails  = (clone $studentsQuery)->get();

    	if($request->ajax()){

			return Datatables::of($studentsDetails)
	        ->addIndexColumn()

			->addColumn('checkbox', function($row) use ($academicYear){
				if($row->academic_year != $academicYear && $row->status != 'active') {
					return '<input type="checkbox" class="row-select abc" value="'.$row->student_id.'" data-id=" '.$row->student_id .'" disabled>';
				}else{
					return '<input type="checkbox" class="row-select" value="'.$row->student_id.'" data-id="'. $row->student_id .'">';
				}
		    })

	        ->addColumn('class_id', function($row) {
	        	return $row->display_classname;
            })

			->addColumn('section_id', function($row) use ($customClass1, $academicYear){
				if ($row->academic_year == $academicYear){
					$html = '<select class="form-control mx-0 w-100" name="section_id" data-section="'.$row->section_id.'" data-id= '.$row->student_id.' id="section" value="'.$row->class_id.'" >
						<option value="">Section</option>';
						foreach ($customClass1[$row->class_id] as $section) {
							$html .= '<option value="' . $row->class_id . '"';
							if ($row->section_id == $section) {
								$html .= ' selected';
							}
							$html .= '>' . $section . '</option>';
						}
					$html .= '</select>';
					return $html;
				}else{ 	
					return $row->section_id;
				}       	
            })

            ->addColumn('gender' , function($row) {
				return $row->gender;
            })

	        ->addColumn('dob', function($row) {

	        	$formatted_date = null;
		        if (!empty($row->dob)) {
		            $timestamp = strtotime($row->dob);
		            if ($timestamp !== false) {
		                $formatted_date = date('Y-m-d', $timestamp);
		            } else {
		                $formatted_date = 'Fill date';
		            }
		        } else {
		            $formatted_date = 'No date provided';
		        }

		   		$datehtml = '';
				$hasDobError = false;

				if ((isset($row->isValidAge) && $row->isValidAge === 0) || $formatted_date == 'Fill date') {
					$hasDobError = true;
				}
				$formattedDob = date('d M Y', strtotime($row->dob));

				if ($hasDobError) {
					return '<span class="has-dob-error"
						data-dob-error="true"
						data-dob="'.$formattedDob.'"
						data-id="'.$row->student_id.'">'
						.$formattedDob.
					'</span>';
				} else {
					$datehtml .= '<span
						data-dob="'.$formattedDob.'"
						data-id="'.$row->student_id.'">'
						.$formattedDob.
					'</span>';
				}

                return $datehtml;
            })

			->addColumn('email_id', function ($row) use ($emailCounts) {
				$count = $emailCounts[$row->email_id] ?? 0;
				$email = ($row->email_id);
				// if ($count >= 2) {
				// 	$email .= ' <span class="badge badge-danger"><i class="fa fa-ban" title="This email id is used '  . $count . ' times"></i></span>';
				// }
				return $email;
			})

	        ->addColumn('status', function($row) use ($academicYear){
				$status = null;
				if ($row->academic_year == $academicYear){
					$status = ['active','transfer'];
				}else{
					$status = ['active','transfer','promoted','failed'];
				}
	        	
            	$statusHtml = '<select class="form-control" name="status" id="studentStatus" data-status="'.$row->status.'" data-id="'.$row->student_id.'" >
	                <!--option value="">Select Status</option-->';
					foreach ($status as $data) {
						$statusHtml .= '<option value="' . $data . '"';
						if ($data == $row->status) {
							$statusHtml .= ' selected';
						}
						$statusHtml .= '>' . ucfirst($data) . '</option>';
					}
				$statusHtml .= '</select>';
            	return $statusHtml;
            })
			->addColumn('student_display_name', function($row) {
				if($row->is_pwd == 1){
					return $row->student_name . ' <span style="color:white; background:#e74c3c; padding:2px 6px; border-radius:4px; font-size:10px;">CWSN</span>';
				} else {
					return $row->student_name;
				}
			})
			->addColumn('created_at', function($row) {
				return Carbon::parse($row->created_at)->format('d-m-Y');
			})

			->addColumn('rollno', function($row) use($academicYear) {
				// if ($row->academic_year == $academicYear){
				// 	return '<input type="text" class="form-control rollno-input" data-rollno="'.$row->rollno.'"  value="'.$row->rollno.'" data-id="'.$row->student_id.'">';
				// }else{
				// 	}
				return $row->rollno;
			})

			->addColumn('edit_button', function($row) use($academicYear) {

				if ($row->academic_year == $academicYear){
					return '<div class="d-flex align-items-center">
								<button class="btn btn-sm btn-primary edit-student" 
										data-id="'.$row->student_id.'" 
										title="edit '.$row->student_name.' details">
									<i class="fas fa-edit"></i>
								</button>
								<button class="btn btn-sm btn-primary mx-1 login-as-student" 
										data-id="'.$row->student_id.'" 
										title="Login as '.$row->student_name.'">
									<i class="fa-solid fa-right-to-bracket"></i>
								</button>
							</div>';
				}else{
					return '<button class="btn btn-sm btn-secondary" disabled>
								<i class="fas fa-edit"></i>
							</button>';
				}
			})
			

            ->rawColumns(['checkbox','student_display_name','gender','class_id','section_id','rollno','dob','email_id','status','created_at','edit_button'])
	        ->toJson();
        }


        if($studentsDetails->count() > 0){
        	$check  = 'true';
        }else{
        	$check = 'false';
        	$classList = Sclass::select('id','name')->where('status', 1)->orderBy('orders')->get();
        }

		$pwdDetails = DB::table('pwd_categories')
		->join('pwd_types', 'pwd_types.pwd_cat_id', '=', 'pwd_categories.id')->get();

		$anthropometricData = DB::table('anthropometric_table')->orderBy('id')->get()->groupBy('anthropometric_type');
		

        $logs = StudentImportLog::with('user')
        ->where('user_id', Auth::id())->where('is_active', 'active')
        ->orderBy('created_at', 'desc')
        ->get();
		$promotionLog = DB::table('students_promotion_status')->where('school_id',$schoolId)
		->orderBy('created_at', 'desc')
        ->get();

		$title = 'Manage Students';
		return view('school.managestudent', compact('title','studentsDetails','studentsDetails1','classes','check','classList','logs', 'promotionLog', 'data','pwdDetails','emailGroups','hasPreviousYearData', 'anthropometricData','academicYear'));
	} 	



	// trainers credentials 19-11-2025

	public function exportSchoolUsers(Request $request) {

	    $schoolUserIds = $request->input('school_user_ids', []);
	    if(empty($schoolUserIds)) {
	        return response()->json(['message' => 'No users selected'], 400);
	    }

	    $timestamp = Carbon::now()->format('Ymd_His');
		if($request->role=='trainer'){
			$fileName = "trainers-credential_{$timestamp}.xlsx";
			return Excel::download(new TrainerCredentials($schoolUserIds), $fileName);
		}
	}
		// for age validation
    private function isValidAge($class, $age){

		$classDetails = DB::table('class')->where('id', $class)->first();

		if (!$classDetails) {
			return false; 
		}

		$minAge = $classDetails->min_age;
		$maxAge = $classDetails->max_age;

		return ($age >= $minAge && $age <= $maxAge);
	}

	private function ageSuggestion($class){
		$classDetails = DB::table('class')->where('id', $class)->first();

		$suggestions = [];
 		$suggestions = [$classDetails->min_age, $classDetails->max_age];
		
		return $suggestions;

	}

		// roll number suggestions 
	public function rollNoSuggestion(Request $request){


		$assignedRollNumbers = DB::table('students')
			->where('school_id', $request->schoolId)
			->where('class_id', $request->class_id)
			->where('section_id', $request->section_id)
			->whereNotNull('rollno')
			->pluck('rollno')
			->map(function ($num) {
				return (int) $num;
			})
			->toArray();

		$maxAssigned = !empty($assignedRollNumbers) ? max($assignedRollNumbers) : 0;

		$studentCount = DB::table('students')
			->where('school_id', $request->schoolId)
			->where('class_id', $request->class_id)
			->where('section_id', $request->section_id)
			->count();

		$maxRange = max($maxAssigned, $studentCount);

		$suggestions = [];

		for ($i = 1; $i <= $maxRange; $i++) {
			if (!in_array($i, $assignedRollNumbers)) {
				$suggestions[] = $i;
				if (count($suggestions) >= 5) break;
			}
		}

		$next = $maxRange + 1;
		while (count($suggestions) < 5) {
			if (!in_array($next, $assignedRollNumbers)) {
				$suggestions[] = $next;
			}
			$next++;
		}

		return response()->json([
			'suggested_roll_numbers' => $suggestions
		]);
	}

	// to edit student details 

	public function EditStudentDetails(Request $request){
		try {

			$student = DB::table('students')->where('id', $request->s_id)->first();
			if (!$student) {
				return response()->json(['status' => 'fail', 'message' => 'Student not found.']);
			}

			$rules = [
				'editStudentName' => 'required|string|max:100|regex:/^[a-zA-Z][a-zA-Z\s.]*$/u',
				'editStudentEmail' => 'required|email:rfc,dns|max:255',
				'editStudentSection' => 'required',
				'editStudentGender' => 'required|in:Male,Female',
				'editStudentStatus' => 'required|in:active,transfer',
				'editStudentRollno' => [
					'required',
					'numeric',
					'min:1',
					'max:9999',
					function ($attribute, $value, $fail) use ($request, $student) {
						$exists = Sstudent::where('class_id', $request->input('editStudentClass'))
							->where('school_id', (string)$student->school_id)
							->where('academic_year', '2026-2027')
							->where('section_id', $request->editStudentSection)
							->where('rollno', $value)
							->where('id', '!=', $request->s_id)
							->value('student_name');

						if ($exists) {
							$fail('The roll number is already assigned to : ' . $exists);
						}
					}
				],
				'editStudentDOB' => 'required|date',
				'is_pwd' => 'required|in:0,1',
				'pwdTypes' => [
					function ($attribute, $value, $fail) use ($request) {
						if ($request->is_pwd == 1) {
							if (empty($value) || $value === 'null') {
								$fail('Please select at least one disability type.');
							}
						}
					}
				],
			];

			$customMessages = [
				'editStudentName.required' => 'Please enter student name.',
				'editStudentName.regex' => 'Name should contain only letters, spaces, and dots.',
				'editStudentName.max' => 'Maximum character length is 100.',
				'editStudentEmail.required' => 'Email address is required!',
				'editStudentEmail.email' => 'Please provide a valid email address.',
				'editStudentGender.required' => 'Please select gender.',
				'editStudentDOB.required' => 'Please select student\'s birth date.',
				'editStudentSection.required' => 'Please select section.',
				'editStudentRollno.required' => 'Please assign a roll number to the student.',
				'editStudentRollno.numeric' => 'Roll number must be a number.',
				'editStudentRollno.min' => 'Roll number must be at least 1.',
				'editStudentRollno.max' => 'Roll number cannot exceed 9999.',
				'editStudentStatus.in' => 'Student status must be either active or transfer.',
			];

			$validator = Validator::make($request->all(), $rules, $customMessages);

			if ($validator->fails()) {
				return response()->json([
					'status' => 'fail',
					'error' => $validator->errors()
				]);
			}
			$age = \Carbon\Carbon::parse($request->editStudentDOB)->age;
			$isValidAge = $this->isValidAge($request->editStudentClass, $age);

			if (!$isValidAge && !$request->has('force_update')) {

				$classDetails = DB::table('class')
					->where('id', $request->editStudentClass)
					->first();

				return response()->json([
					'status' => 'age_warning',
					'message' => "Age should be between {$classDetails->min_age} to {$classDetails->max_age} years for Class-{$request->editStudentClass}. Do you want to proceed?"
				]);
			}

			$custom_class_id = DB::table('custom_classes')
				->where('school_id', $student->school_id)
				->where('class_id', $request->editStudentClass)
				->where('section', $request->editStudentSection)
				->value('id');

			if (!$custom_class_id) {
				return response()->json([
					'status' => 'fail',
					'message' => 'Custom class not found.'
				]);
			}
			// list($disabilities, $pwd_type_id) = explode('|', $request->pwdTypes);
			[$disabilities, $pwd_type_id] = array_pad(explode('|', $request->pwdTypes ?? ''), 2, null);
			
			
			if (empty($disabilities) || $disabilities === 'null') {
				$disabilities = null;
			} elseif (is_string($disabilities)) {
				$disabilities = array_filter(array_map('trim', explode(',', $disabilities)));
			}

			$words = explode(" ", $request->editStudentName);
			$namefirstletter = $words[0];
			$password = strtolower($namefirstletter) . '@' . $request->editStudentAdmissionNo;

			DB::table('students')->where('id', $request->s_id)->update([
				'student_name' => $request->editStudentName,
				'email_id' => $request->editStudentEmail,
				'gender' => $request->editStudentGender,
				'password' => Hash::make($password),
				'dob' => $request->editStudentDOB,
				'class_id' => $request->editStudentClass,
				'custom_class_id' => $custom_class_id,
				'section_id' => $request->editStudentSection,
				'rollno' => $request->editStudentRollno,
				'status' => $request->editStudentStatus,
				'is_pwd' => $request->is_pwd,
				'apaarId' => $request->editStudentapaarId,
				'updated_at' => now(),
			]);

			$meta = DB::table('students_meta')->where('student_id', $request->s_id)->first();
			
			if ($meta) {
				DB::table('students_meta')
					->where('student_id', $request->s_id)
					->update([
						'is_pwd' => $request->is_pwd,
						'disability_types' => $disabilities ? json_encode($disabilities) : null,
						'anthropometric_height' =>$request->height_measurement_edit,
						'anthropometric_weight' =>$request->weight_measurement_edit,
						'updated_at' => now(),
					]);
			} else {
				DB::table('students_meta')->insert([
					'student_id' => $request->s_id,
					'is_pwd' => $request->is_pwd,
					'disability_types' => $disabilities ? json_encode($disabilities) : null,
					'anthropometric_height' =>$request->height_measurement_edit,
					'anthropometric_weight' =>$request->weight_measurement_edit,
					'created_at' => now(),
					'updated_at' => now(),
				]);
			}


			if ((int) $request->is_pwd === 1) {

			    if (in_array((int) $pwd_type_id, [15, 16, 17, 18,19])) {  //check for physical/locomotor disability.
			       DB::table('student_rpwd_mapping')->updateOrInsert([	'student_id' => $request->s_id,],
						[
							'pwd_type_id' => $pwd_type_id,
							'anthropo_ht_id' => $request->height_measurement_edit ,
							'anthropo_wt_id' => $request->weight_measurement_edit ,
						]
					);
			    }else{
				    DB::table('student_rpwd_mapping')->updateOrInsert(
				        ['student_id' => $request->s_id],
				        [
				            'pwd_type_id'      => $pwd_type_id,
				            'anthropo_ht_id'   => null,
				            'anthropo_wt_id'   => null,
				        ]
				    );
			    }
			}

			if ((int) $request->is_pwd === 0) {
				DB::table('student_rpwd_mapping')->where('student_id',$request->s_id)->delete();
			}

		
			return response()->json([
				'status' => 'success',
				'message' => 'Student details updated successfully.'
			]);

		} catch (\Exception $e) {
			\Log::error('EditStudentDetails failed', [
				'message' => $e->getMessage(),
			]);

			return response()->json([
				'status' => 'fail',
				'message' => 'Something went wrong. Please try again.'
			]);
		}
	}


   	public function updatedob(Request $request){

		try {

			$studentId = $request->post('student_id');
			$newDate = $request->post('new_date');

			$student = DB::table('students')->where('id', $studentId)->first();

			$age = \Carbon\Carbon::parse($newDate)->age;

			$isValidAge = $this->isValidAge($student->class_id, $age);

			if (!$isValidAge && !$request->boolean('force_update')) {

				$classDetails = DB::table('class')
					->where('id', $student->class_id)
					->first();

				return response()->json([
					'status' => 'age_warning',
					'message' => "Age should be between {$classDetails->min_age} to {$classDetails->max_age} years for Class-{$student->class_id}. Do you want to proceed?"
				]);
			}

			// Update DOB
			DB::table('students')
				->where('id', $studentId)
				->update(['dob' => $newDate]);

			return response()->json([
				'status' => 'success',
				'message' => 'DOB updated successfully.'
			]);

		} catch (\Exception $e) {

			return response()->json([
				'status' => 'fail',
				'message' => 'Something went wrong. Please try again.'
			]);
		}
   	}

   	/**
   	 * Update Class Section
   	 * */
   	public function updateSection(Request $request){

		try {

			$userId = Auth::user()->id;
			$schoolId = DB::table('school_reference')->where('school_user_id',$userId)->where('status', 1)->value('school_id');

			$studentId = $request->post('student_id');
			$classId = $request->post('classId');
			$section = $request->post('section');

			$customClassData = DB::table('custom_classes')->where('school_id', $schoolId)->where('class_id', $classId)->where('section' , $section)->get();
			if($customClassData->isNotEmpty()){

				foreach($customClassData as $data){
					Sstudent::where('id', $studentId)->update([
			           'class_id' => $data->class_id,
			           'custom_class_id' => $data->id,
			           'section_id' => $section,
			        ]);

			        Report::where('student_id', $studentId)->update([
			           'class_id' => $data->class_id,
			           'custom_class_id' => $data->id,
			        ]);
				}
	        	echo 'Section updated sucessfully';

			}else{
				echo "Selected Section for this class not available";
			}

	    } catch (\Exception $e) {
		    return $e->getMessage();
		}

   	}
	/**
   	 * Update Email id
   	 * */
	public function updateEmailId(Request $request){
		$validator = Validator::make($request->all(), [
			'student_id' => 'required|integer|exists:students,id',
			'email' => 'required|email:rfc,dns|max:255',
		], [
			'student_id.required' => 'Student ID is required.',
			'student_id.exists' => 'Student record not found.',
			'email.required' => 'Please enter an email address.',
			'email.email' => 'Please enter a valid email address.',
			'email.max' => 'Email address cannot exceed 255 characters.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'status' => 'fail',
				'message' => $validator->errors()->first(),
				'errors' => $validator->errors()
			], 422);
		}

		try {
			$email = $request->email;
			$studentId = $request->student_id;
			$student = DB::table('students')->where('id', $studentId)->first();
			// Update Email
			DB::table('students')
				->where('id', $studentId)
				->update([
					'email_id' => $email,
					'email_flag' => '1',
					'updated_at' => now(),
				]);

			return response()->json([
				'status' => 'success',
				'message' => 'Email Id updated successfully.'
			]);

		} catch (Throwable $e) {

			return response()->json([
				'status' => 'fail',
				'message' => 'Unable to update email address. Please try again later.'
			], 500);
		}
	}

	/**
	 * Add New Section
	 * **/
	public function AddSection(Request $request){
		$messages = [
			'section.regex' => 'Section can only contain letters, numbers and single spaces.',
		];

		$validator = Validator::make($request->all(), [
			'classId' => 'required',
			'section' => [
				'required',
				'regex:/^[a-zA-Z0-9]+([ -][a-zA-Z0-9]+)*$/',
			],
		], $messages);

		if ($validator->fails()) {
			return response()->json([
				'status' => false,
				'message' => $validator->errors()->first()
			]);
		}

		try {

			$userId = Auth::user()->id;

			$schoolId = DB::table('school_reference')
				->where('school_user_id', $userId)
				->where('status', 1)
				->value('school_id');

			if (!$schoolId) {
				return response()->json([
					'status' => false,
					'message' => 'School not found.'
				]);
			}

			$checkExistingSection = ScustomClass::where('school_id', $schoolId)
				->where('class_id', $request->classId)
				->where('section', $request->section)
				->exists();

			if ($checkExistingSection) {
				return response()->json([
					'status' => false,
					'message' => 'Section already exists.'
				]);
			}

			$nomenclature = ScustomClass::where('class_id', $request->classId)->where('school_id', $schoolId)->value('nomenclature');
            $maxOrder = ScustomClass::where('school_id', $schoolId)->max('orders') ?? 0;
            $customClass = ScustomClass::create([
                'school_id' => $schoolId,
                'class_id' => $request->classId,
                'section' => $request->section,
                'nomenclature' => $nomenclature ?? 'Class ' . $request->classId,
                'orders' => $maxOrder + 1,
                'status' => 1,
            ]);

			return response()->json([
				'status' => true,
				'section' => $request->section,
				'message' => 'Section added successfully.'
			]);

		} catch (\Exception $e) {

			\Log::error('Add Section Error: ' . $e->getMessage());

			return response()->json([
				'status' => false,
				'message' => 'Something went wrong. Please try again.'
			], 500);
		}
	}


   	/**
   	 * Add or Register New Student Student.
   	 * */
   	public function addStudent(Request $request){

   		$rules = [
		    'student_name'  => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z]+\.?(?:[ .\'][a-zA-Z]+)*$/'],		    				
		    'studentuid'    => 'required|min:5|max:250',
		    'email'         => 'required|email:rfc,dns|max:255',
		    'gender' 		=> 'required|in:Male,Female,Transgender',
		    'dob'           => 'required|date',
		    'section'       => 'required|not_in:0',
		    'class'         => 'required|not_in:0',			
			'apaarId' 		=> 'nullable|digits:12',
		    'rollno'        => ['required', 'numeric', 'min:1', 'max:999999',
		    function ($attribute, $value, $fail) use ($request) {
		        $exists = Sstudent::where('class_id', $request->input('class'))->where('school_id', $request->input('schools_id'))->where('academic_year', '2026-2027')->where('section_id', $request->input('section'))->where('rollno', $value)->value('student_name');

		            if ($exists) {
		                $fail('The roll number is already assigned to : ' .$exists );
		            }
		        }
		    ],
		     'student_uid'   => ['required',
		        function ($attribute, $value, $fail) use ($request) {
		            $existingStudent = Sstudent::where('student_uid', $value) ->where('school_id', $request->input('schools_id'))->where('academic_year', '2026-2027')->whereNotIn('status',['deactivated','inactive'])->first();
		            if ($existingStudent) {
		                $fail('The registration number is already assigned to : ' . ucfirst($existingStudent->student_name));
		            }
		        }
			],
			'is_pwd_add' => 'required|in:0,1',
			'pwdTypesForAdd' => [
				function ($attribute, $value, $fail) use ($request) {
					if ($request->is_pwd_add == 1) {
						if (empty($value) || $value === 'null') {
							$fail('Please select at least one disability type.');
						}
					}
				}
			],
		];

		// Custom validation messages
		$customMessages = [
		    'student_name.required' => 'Please enter student name',
		    'student_name.regex'    => 'Name should contain only letters, spaces, and dots.',
		    'student_name.max'      => 'Maximum character length is 100',

		    'student_uid.required'   => 'Please enter student registration number',
		    'student_uid.numeric'    => 'Registration number should only contain numeric values',
		    // 'student_uid.digits_between' => 'Registration number should be between 1 and 7 digits',

		    'email.required'        => 'Email address is required!',
		    'email.email'           => 'Please provide a valid email address',

		    'gender.required'       => 'Please select gender',
		    'dob.required'          => 'Please select student\'s birth date',
		    'class.required'        => 'Please select class',
		    'section.required'      => 'Please assign class section',

		    'rollno.required'       => 'Please assign roll number to the student',
		    'rollno.numeric'      	=> 'Roll number must be a number.',
		    'rollno.max' 			=> 'Roll number cannot exceed 999999.',
		    'studentuid.required'   => 'Please provide student user id',
		    'studentuid.min'        => 'Student user id must be at least 8 characters',
		];


	    $validator = Validator::make($request->all(), $rules, $customMessages);

	    if ($validator->fails()) {
	        return response()->json(['status' => 'fail', 'error' => $validator->errors()]);
	    }

	    try {

	    	$custom_class_id = DB::table('custom_classes') ->where('class_id', $request->post('class'))
	            ->where('section', $request->post('section'))->where('school_id', $request->post('schools_id'))
	            ->value('id');

	        $words = explode(" ", $request->post('student_name'));
	        $namefirstletter = $words[0];
	        $password = strtolower($namefirstletter) . '@' . $request->post('student_uid');
			$year = date('Y');
            $month = date('m');

            $academicYear = ($month >= 4)
                ? $year . '-' . ($year + 1)
                : ($year - 1) . '-' . $year;

			[$disabilities, $pwd_type_id] = array_pad(explode('|', $request->pwdTypesForAdd ?? ''), 2, null);

			if (empty($disabilities) || $disabilities === 'null') {
				$disabilities = null;
			} elseif (is_string($disabilities)) {
				$disabilities = array_filter(array_map('trim', explode(',', $disabilities)));
			}

	        if (!empty($custom_class_id)) {
	            $data = Sstudent::create([
	                'school_id'     => $request->post('schools_id'),
	                'school_code'   => $request->post('school_code'),
	                'student_uid'   => $request->post('student_uid'),
	                'student_name'  => $request->post('student_name'),
	                'gender'        => $request->post('gender'),
	                'class_id'      => $request->post('class'),
	                'custom_class_id'=> $custom_class_id,
	                'section_id'    => $request->post('section'),
	                'dob'           => $request->post('dob'),
	                'user_id'       => $request->post('studentuid'),
	                'password'      => Hash::make($password),
					'password_generated' => 1,
	                'email_id'      => $request->post('email'),
	                'rollno'        => $request->post('rollno'),
	                'status'        => $request->post('status'),
					'is_pwd'		 => $request->is_pwd_add,
					'academic_year' => $academicYear,
					'apaarId' 		=> $request->post('apaarId'),
	            ]);

				if($request->is_pwd_add == 1){

					DB::table('student_rpwd_mapping')->insert([
						'student_id' => $data->id,
						'pwd_type_id' => $pwd_type_id,
						'anthropo_ht_id' => $request->height_measurement_add ?? null,
						'anthropo_wt_id' => $request->weight_measurement_add ?? null,				
					]);
				}

	            $className = Sclass::find($data->class_id)->value('name');

				return response()->json([
	                'className' => $className,
	                'data' => $data,
	                'student_name' => $request->post('student_name'),
	                'StudentUserId' => $request->post('studentuid'),
	                'Password' => $password,

	                'status' => 'success',
	                'message' => 'Student added successfully'
	            ]);
	        } else {
	            return response()->json([
	                'status' => 'fail',
	                'message' => 'Selected section for this class is not available'
	            ]);
	        }
	    } catch (\Throwable $e) {
			\Log::error('Student registration error', [
				'message' => $e->getMessage(),
				'file' => $e->getFile(),
				'line' => $e->getLine()
			]);

			return response()->json([
				'status' => 'fail',
				'message' => 'Failed to add student. Please try again.'
			], 500);
		}
   	}

   	/**
   	 * Get Section based on selected class.
   	 * */
   	public function getClassSection(Request $request){

   		$userId = Auth::user()->id;
		$schoolId = DB::table('school_reference')->where('school_user_id',$userId)->where('status', 1)->value('school_id');

   		if($request->ajax()){
   			$classAndSection = ScustomClass::where('school_id',$schoolId)->where('class_id',$request->post('classId'))->select('section')->groupBy('section')->orderBy('section', 'asc')->get();
			return response()->json(['status' => 'success', 'data' => $classAndSection]);
   			echo $html;
   		}
   	}

   	public function changegender(Request $request){

   		try {
			$userId = Auth::user()->id;
			$schoolId = DB::table('school_reference')->where('school_user_id',$userId)->where('status', 1)->value('school_id');

			if($request->ajax()){
				Sstudent::find($request->post('studentId'))->update([
					'gender' => $request->post('gender'),
				]);

				echo 'Gender updated sucessfully';
			}

		} catch (\Exception $e) {
			return $e->getMessage();
		}
   	}

   	public function changeStatus(Request $request)
	{

   		try {
			$userId = Auth::user()->id;
			$schoolId = DB::table('school_reference')->where('school_user_id',$userId)->where('status', 1)->value('school_id');

			if($request->ajax()){

				Sstudent::find($request->post('studentId'))->update([
					'status' => $request->post('status'),
					'updated_at' => now(),
				]);

				if($request->input('status') && $request->input('status') === 'failed'){

					$student = Sstudent::find($request->post('studentId'));

					Sstudent::create([
                        'school_id'         => $student->school_id,
                        'school_code'       => $student->school_code,
                        'student_uid'       => $student->student_uid,
                        'student_name'      => $student->student_name,
                        'gender'            => $student->gender,
                        'class_id'          => $student->class_id,
                        'custom_class_id'   => $student->custom_class_id,
                        'section_id'        => $student->section_id,
                        'dob'               => $student->dob,
                        'user_id'           => $student->user_id,
                        'password'          => $student->password,
                        'email_id'          => $student->email_id,
                        'rollno'            => $student->rollno,
                        'domicile'          => $student->domicile,
                        'fav_sport'         => $student->fav_sport,
                        'hobbies'           => $student->hobbies,
                        'apaarId'           => $student->apaarId,
                        'aadhaarId'         => $student->aadhaarId,
                        'passport'          => $student->passport,
                        'status'            => 'active',
                        'academic_year'     => '2026-2027',
                    ]);
				}

				echo 'Status updated sucessfully';
			}

		} catch (\Exception $e) {
	        $errorMessage = 'Update failed';
	        $httpCode = 500;
	        
	        // Detect database lock errors
	        if (str_contains($e->getMessage(), 'Lock wait timeout') || str_contains($e->getMessage(), 'deadlock') || str_contains($e->getMessage(), 'lock conflict')) {	            
	            $errorMessage = 'The system is currently busy processing other requests. Please try again in a few moments.';
	            $httpCode = 423; 
	        }
	        
	        // Log::error('Status update failed: '.$e->getMessage());
	        Log::error('Status update failed');
	        return response()->json(['error' => $errorMessage], $httpCode);
	    }
   	}
	
	
	/**
   	 * Delete students 23_Feb
   	 * */
	
	public function DeleteStudent(Request $request) {

	    $action = $request->input('action');
	    $ids = $request->input('ids', []);

	    if (empty($ids) || !in_array($action, ['delete', 'trash'])) {
	        return response()->json(['message' => 'Invalid request.'], 400);
	    }
		$year = date('Y');
		$month = date('m');
		$academicYear = ($month >= 4)
			? $year . '-' . ($year + 1)
			: ($year - 1) . '-' . $year;

		if ($action === 'delete') {
			
			
		    $students = DB::table('students')->select('id', 'school_id', 'school_code', 'student_uid', 'student_name', 'gender', 'class_id', 'custom_class_id', 'section_id','dob','user_id','email_id','rollno','academic_year','is_pwd','batchId','paymentStatus','batchCreatedAt','careersPaymentRef','gatewayTxnId','paidOn','updatedOn','apaarId')
		        ->whereIn('id', $ids)->where('academic_year', $academicYear)->get();

		    $deletedData = [];
		    $now = now(); 
		    $userId = Auth::id();

		    foreach ($students as $student) {
		        $deletedData[] = [
		            'student_id'       => $student->id,
		            'name'             => $student->student_name,
		            'deleted_by'       => $userId,
		            'deleted_at'       => $now,
		            'school_id'        => $student->school_id,
		            'custom_class_id'  => $student->custom_class_id,
		            'student_uid'      => $student->student_uid,
		            'json_data'        => json_encode((array) $student),
		        ];
		    }

		    if (!empty($deletedData)) {
		        DB::table('deleted_students')->insert($deletedData);
		    }

		    $deletedCount = DB::table('students')->whereIn('id', $ids)->where('academic_year', $academicYear)->delete();
		    AuditHelper::log('action', 'Deleted Students');

		    return response()->json([
				'status' => true,
				'deleted' => $deletedCount,
				'message' => "$deletedCount student(s) deleted successfully."
			]);
		}



	    if ($action === 'trash') {
	        Sstudent::whereIn('id', $ids)->update(['status' => 'trashed']);


	        return response()->json(['message' => 'Selected students moved to trash successfully.']);
	    }

	    return response()->json(['message' => 'Action performed successfully.']);
	}

	/**
   	 * Promote students by students Id 22_Apr
   	 * */
	
	public function PromoteStudentIds(Request $request){

		try {	

			$userId = Auth::id();

			$ids = $request->input('ids', []);
			
			$year = date('Y');
			$month = date('m');
			$academicYear = ($month >= 4)
				? $year . '-' . ($year + 1)
				: ($year - 1) . '-' . $year;

			[$startYear, $endYear] = explode('-', $academicYear);
			$previousAcademicYear = ($startYear - 1) . '-' . ($endYear - 1);
				
			$studentIds = Sstudent::whereIn('id', $ids)
				->where('status', 'active')
				->where('academic_year', $previousAcademicYear)
				->pluck('id')
				->toArray();
			

			$schoolId = DB::table('school_reference')
					->where('school_user_id', $userId)
					->where('status', 1)
					->value('school_id');

			if (empty($studentIds)) {
				return response()->json([
					'status' => false,
					'message' => 'Selected students have already been promoted.'
				], 400);
			}

			$promotionId = DB::table('students_promotion_status')->insertGetId([
				'school_id' => $schoolId,
				'total_students' => count($studentIds),
				'promoted_students' => 0,
				'transferred_students' => 0,
				'status' => 'pending'
			]);

			PromoteStudentsByIdsJob::dispatch($studentIds, $schoolId, $promotionId)->onQueue('upload_test');

			return response()->json([
				'status' => true,
				'message' => 'Promotion Request Submitted Successfully.'
			]);
		} catch (\Throwable $th) {
			$promotionId = DB::table('students_promotion_status')->where('school_id', $schoolId,)->update([				
				'status' => 'failed'
			]);
			return response()->json([
				'status' => false,
				'message' => 'Failed to start promotion.',
				'error' => $e->getMessage()
			], 500);
		}
	}

	public function PromotionIdsStatus(){
		$userId = Auth::id();
		$schoolId = DB::table('school_reference')
			->where('school_user_id', $userId)
			->where('status', 1)
			->value('school_id');

		$logs = DB::table('students_promotion_status as sps')
			->select(
				'sps.total_students',
				'sps.promoted_students',
				'sps.transferred_students',
				'sps.status',
				'sps.updated_at',
				'sps.completed_at',
			)
			->where('sps.school_id', $schoolId)
			->orderByDesc('sps.id')
			->get();

		return response()->json([
			'html' => view('modals.students-promotion-status-table', compact('logs'))->render()
		]);
	}


	/**
	* download students record 
	* 01-Aug
	**/ 
	public function downloadStudentProfile(Request $request) {
	    try {

	        $userId = Auth::id();

	        $schoolId = DB::table('school_reference')
	            ->where('school_user_id', $userId)
	            ->where('status', 1)
	            ->value('school_id');

	        $studentIds = [];
	        $selectAll = true;

	       
	      	$selectedYear = $request->input('selectedYear');
	        if(empty($selectedYear)){
	        	$selectedYear = '2025-2026';
	        }

	        if ($request->filled('student_ids')) {
	            $studentIds = array_map('intval', (array) $request->student_ids);
	            if (empty($studentIds)) {
	                return response()->json([
	                    'status' => false,
	                    'message' => 'No students selected.'
	                ], 400);
	            }
	            $selectAll = false;
	        }
	        $fileName = 'StudentDataUploadFormat' . now()->format('Ymd_His') . '.xlsx';

	        return Excel::download( new ExportStudentProfile(  $schoolId, $studentIds, $selectAll, $selectedYear), $fileName );

	    } catch (\Throwable $e) {

	        \Log::error('Student export failed: ' . $e->getMessage());

	        return response()->json([
	            'status' => false,
	            'message' => $e->getMessage(),
	            'line' => $e->getLine(),
	            'file' => $e->getFile(),
	        ], 500);
	    }
	}


	/**
   	 * 28-05-2025
   	 * Download the template for uploading the student profile data.
   	 * */
   	public function downloadTemplate() {
      	
        $templatePath = public_path('downloads/StudentDataUploadFormat.xlsx');

        $headers = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ];

        return Response::download($templatePath, 'PersonalProfile.xlsx', $headers);
    }

    /**
   	 * Download student profile's Sample Data.
   	 * */
    public function sampleData() {
      	

      	// echo "string"; exit();

        $templatePath = public_path('downloads/SampleData.xlsx');

        $headers = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ];

        return Response::download($templatePath, 'SampleData.xlsx', $headers);
    }


    public function downloadDuplicates(){

    	$filename = Session::get('duplicate_records_file');
    	if (!$filename || !Storage::disk('local')->exists($filename)) {
	        abort(404, 'No failed import records found.');
	    }

	    $duplicateRecords = json_decode(Storage::disk('local')->get($filename), true);
        return Excel::download(new ExportImproperData($duplicateRecords, 'duplicate'), 'DuplicateRecords_'.Carbon::now()->format('d-m-Y_H-i-s').'.xlsx');
    }

	public function ExistingStudents(){

    	$filename = Session::get('existing_records_file');
    	if (!$filename || !Storage::disk('local')->exists($filename)) {
	        abort(404, 'No failed import records found.');
	    }

	    $duplicateRecords = json_decode(Storage::disk('local')->get($filename), true);
        return Excel::download(new ExportImproperData($duplicateRecords, 'duplicate'), 'ExistingRecords_'.Carbon::now()->format('d-m-Y_H-i-s').'.xlsx');
    }

	public function downloadInvalidData(){

    	$filename = Session::get('invalid_rows_file');
        if (!$filename || !Storage::disk('local')->exists($filename)) {
	        abort(404, 'No failed import records found.');
	    }

        $failedRecords = json_decode(Storage::disk('local')->get($filename), true);
        return Excel::download(new ExportImproperData($failedRecords,'error_list'), 'ErrorList_'.Carbon::now()->format('d-m-Y_H-i-s').'.xlsx')->deleteFileAfterSend(false);
    }
	
    public function downloadErrorList(){

    	$filename = Session::get('failed_imports_file');
        if (!$filename || !Storage::disk('local')->exists($filename)) {
	        abort(404, 'No failed import records found.');
	    }

        $failedRecords = json_decode(Storage::disk('local')->get($filename), true);
        return Excel::download(new ExportImproperData($failedRecords,'error_list'), 'ErrorList_'.Carbon::now()->format('d-m-Y_H-i-s').'.xlsx')->deleteFileAfterSend(false);
    }

    

    public function importStudentData_bk(Request $request) {    
	

    	$validator = Validator::make($request->all(), [
	       /* 'upload_student_profile' => ['required','file','mimes:xls,xlsx','max:3000',
	            function($attribute, $value, $fail) {
	                if ($value->isValid()) {
	                    $fileName = $value->getClientOriginalName();
						//echo $fileName;
						//echo "------------";
	                    if ($fileName !== 'PersonalProfile.xlsx') {
	                        $fail('Invalid file name. Please upload the file named "PersonalProfile.xlsx".');
	                    }
	                }
	            }
	        ],*/
	    ], 
	    [
	        'upload_student_profile.required'=> 'Please select a document file.',
	        'upload_student_profile.file'	 => 'No file has been selected. Please choose a file.',
	        'upload_student_profile.mimes' 	 => 'The selected file must be in either the xls or xlsx format.',
	        'upload_student_profile.max' 	 => 'File size should not be more than 3MB.',
	    ]);

        if ($validator->fails()){
        	
            $errorContent = '<ul style="list-style-type: none;">';
            foreach($validator->errors()->getMessages() as $validationErrors){
                if (is_array($validationErrors)) {
                    foreach($validationErrors as $validationError){
                        $errorContent .= '<li>'.$validationError.'</li>';
                    }
                } else {
                    $errorContent .= '<li>'.$validationError.'</li>';
                }
            }
            $errorContent .= '</ul>';

            return response()->json([                 
                'error' => $errorContent,             
            ]);             
        }


        $file = $request->file('upload_student_profile');
        $userId = Auth::user()->id;
		$schoolId = DB::table('school_reference')->where('school_user_id',$userId)->where('status', 1)->value('school_id');
        $action = $request->post('event');
        $importData = new ImportStudentProfile($schoolId, $action);   
    	$dataArray = Excel::toArray($importData, $file);
	    $totalRecords = count($dataArray[0]);

        if($action == 'preview'){

        	if(Sstudent::where('school_id','=', $schoolId)->select('id')->count() > 0 ){

        		/*$existingRecords = Sstudent::whereIn('student_uid', array_column($dataArray[0], 'student_uid'))->get();
		        $duplicates = array_filter($dataArray[0], function($row) use ($existingRecords) {
		            return in_array($row['student_uid'], $existingRecords->pluck('student_uid')->toArray());
		        });*/



		        $conditions = array_map(function($row) {
				    return [
				        'student_uid' => $row['student_uid'],
				        'school_code' => $row['school_code'],
				    ];
				}, $dataArray[0]);

		        $existingRecords = Sstudent::where(function($query) use ($conditions) {
				    foreach ($conditions as $condition) {
				        $query->orWhere(function($q) use ($condition) {
				            $q->where('student_uid', $condition['student_uid'])
				              ->where('school_code', $condition['school_code']);
				        });
				    }
				})->get();

		        $existingRecordsArray = $existingRecords->map(function($record) {
				    return [
				        'student_uid' => $record->student_uid,
				        'school_code' => $record->school_code,
				    ];
				})->toArray();


		        $duplicates = array_filter($dataArray[0], function($row) use ($existingRecordsArray) {
				    return in_array([
				        'student_uid' => $row['student_uid'],
				        'school_code' => $row['school_code'],
				    ], $existingRecordsArray);
				});
				


        		$summary = '';
        		$summary = 'The Excel file contains '.$totalRecords . ' records. Please review and confirm to proceed with the import.';
		        $confirmButtonText = "Yes, Import it!";
		        $buttonClass = 'btn-import';

		        $identicalrecords = $totalRecords - count($duplicates);
		       	if(!empty($duplicates) && $identicalrecords > 0){
		        	Storage::disk('local')->put('duplicate_records.json', json_encode($duplicates));
		        	$confirmButtonText = "Yes, Overwrite it!";
		        	$buttonClass = 'btn-overwrite';
		        	$summary = '<p>The Excel file contains '.$totalRecords.' records including '.count($duplicates).' duplicate entries
		        			<a href="'.route('downloadDuplicates').'"> click to view</a></p>


		        			<div class="form-group mt-2">
	                            <label>Do you want to overwrite existing records?</label>
	                            <input type="radio" id="overwrite" name="importOption" value="override" data-id="Yes, Overwrite it!" checked>
	                            <label for="overwrite">Yes, Overwrite it</label><br>
	                            <input type="radio" id="skip" name="importOption" value="skipandimport" data-id="Skip & Import">
	                            <label for="skip">No, Skip Overwrite & Import New Records Only</label>
	                        </div>';

		        } else if(!empty($duplicates) ){
		        	Storage::disk('local')->put('duplicate_records.json', json_encode($duplicates));
		        	$confirmButtonText = "Overwrite it!";
		        	$buttonClass = 'btn-overwrite';
		        	$summary = '<p>The Excel file contains '.$totalRecords.' records including '.count($duplicates).' duplicate entries
		        			<a href="'.route('downloadDuplicates').'"> click to view</a></p>';
		        }

        	}else{		 
        		$confirmButtonText = "Yes, Import it!";
        		$buttonClass = 'btn-import';    
		       	$summary = 'The Excel file contains '.$totalRecords . ' records. Please review and confirm to proceed with the import.';
        	}

	       	return response()->json(['summary' => $summary,'icon' => 'info','cnfmText' => $confirmButtonText,'btnclass'=>$buttonClass]);

        }else if($action == 'import' || $action == 'skipandimport'){
        	$summary = '';
	        Excel::import($importData, $file);
	        $importedData = $importData->getImportedData();
	        $imProperFormatData =  $importData->imProperFormatData();
	        $summary .= 'Import completed! '.count($importedData).' records were successfully imported into the database.';

	        if(!empty($imProperFormatData)){
	           	Storage::disk('local')->put('failed_imports.json', json_encode($imProperFormatData)); 
	           	$summary .= ' <p>'.count($imProperFormatData).' records could not be imported. <a href="'.route('downloadErrorList').'"> click here to view</a></p>';
	        }

	        return response()->json(['summary' => $summary, 'icon' => 'sucess']);

        }else if($action == 'override'){
        	$summary = '';
	        Excel::import($importData, $file);
	        $importedData = $importData->getImportedData();
	        $imProperFormatData =  $importData->imProperFormatData();

	        $summary .= 'Import completed! '.count($importedData).' records were successfully imported into the database.';
	        if(!empty($imProperFormatData)){
	           	Storage::disk('local')->put('failed_imports.json', json_encode($imProperFormatData)); 
	           	$summary .= ' <p>'.count($imProperFormatData).' records could not be imported. <a href="'.route('downloadErrorList').'"> click here to view</a></p>';
	        }

	        return response()->json(['summary' => $summary, 'icon' => 'sucess']);
        }
    }

	public function importStudentData(Request $request) {    
        $userId = Auth::user()->id;
		$schoolId = DB::table('school_reference')->where('school_user_id',$userId)->where('status', 1)->value('school_id');

		// Step 1: Locking check
	    DB::table('student_import_status')->updateOrInsert(
	        ['school_id' => $schoolId],
	        ['status' => DB::raw('status')]
	    );

	    $statusRow = DB::table('student_import_status')->where('school_id', $schoolId)->first();

	    if ($statusRow->status === 'processing') {
	        $lastUpdated = Carbon::parse($statusRow->updated_at);
	        if ($lastUpdated->diffInMinutes(now()) <= 30) {
	        	return response()->json([
			    	'error' => 'error',
			        'icon' => 'info',
			        'title' => 'Import in Progress',
			        'summary' => 'An import is already in progress. Please wait before uploading again.'
			    ]);
	        }

	        DB::table('student_import_status')->where('school_id', $schoolId)->update(['status' => 'idle']);
	    }

		// DB::table('payment_details')
		// ->where('school_code', $request->school_code)
		// ->where('academic_year',$academicYear)
		// ->update([
		// 	'is_synced' => '0'
		// ]);

	    try{
			$validator = Validator::make($request->all(), [
		    	// 'classnomenclature' => 'required',
		        'upload_student_profile' => ['required','file','mimes:xls,xlsx','max:3000',new ExcelHeaderValidation,

		        	function ($attribute, $value, $fail) {
		                if ($value && $value->isValid()) {
		                    try {
		                        $realPath = $value->getRealPath();
		                        $excelReader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($realPath);
		              
		                        if (!$excelReader->canRead($realPath)) {
		                            $fail('The template format is invalid or corrupted. Please open the file in Excel, use "Save As", select "Excel Workbook (.xlsx)" and re-upload.');
		                            return;
		                        }

		                        $worksheets = $excelReader->listWorksheetInfo($realPath);
		                        if (count($worksheets) > 1) {
		                            $fail('The Excel file must contain only one worksheet. Please remove the additional sheets and upload it again.');
		                            return;
		                        }

		                    } catch (\Throwable $ex) {

		                       $fail('<strong>File layout configuration error detected.</strong><br><br>' .
				                 '<strong>How to correct your file:</strong><br>' .
				                 '<ol style="margin-top: 5px; padding-left: 20px;">' .
				                 '  <li>Open your current file on your computer using <strong>Microsoft Excel</strong> or <strong>Google Sheets</strong>.</li>' .
				                 '  <li>Navigate to the top menu, click on <strong>File</strong>, and select <strong>Save As</strong> (or <em>Download > Microsoft Excel (.xlsx)</em> if using Google Sheets).</li>' .
				                 '  <li>In the file type dropdown menu, explicitly choose <strong>Excel Workbook (*.xlsx)</strong>.</li>' .
				                 '  <li>Provide a new name for the file, click <strong>Save</strong>, and upload this new version instead.</li>' .
				                 '</ol>');
		                    }
		                }
		            }
		           
		        ],
		    ], 
		    [
		        'upload_student_profile.required'=> 'Please select a document file.',
		        'upload_student_profile.file'	 => 'No file has been selected. Please choose a file.',
		        'upload_student_profile.mimes' 	 => 'The selected file must be in either the xls or xlsx format.',
		        'upload_student_profile.max' 	 => 'File size should not be more than 3MB.',			
		    ]);


			if ($validator->fails()){
	        	
	            $errorContent = '<ul style="list-style-type: none;">';
	            $dynamicTitle = 'Validation Error'; 


	            foreach ($validator->errors()->getMessages() as $field => $validationErrors) {
			        foreach ((array)$validationErrors as $validationError) {
			            $errorContent .= '<li>'.$validationError.'</li>';		            
			            // Set dynamic title based on error type
			            // if (str_contains($validationError, 'file name')) {
			            //     $dynamicTitle = 'Filename Mismatch';
			            // } else

			            if (str_contains($validationError, 'headers')) {
			                $dynamicTitle = 'Template Format Error';
			            } elseif (str_contains($validationError, 'worksheet')) {
			                $dynamicTitle = 'Invalid Workbook';
			            } elseif (str_contains($validationError, 'size')) {
			                $dynamicTitle = 'File Too Large';
			            }elseif (str_contains($validationError, 'corrupted') || str_contains($validationError, 'layout')) {
		                    $dynamicTitle = 'Corrupted Template File';
		                }
			        }
			    }

	            $errorContent .= '</ul>';

	            return response()->json([
			    	'error' => 'error',
			        'icon' => 'error',
			        'title' => $dynamicTitle,
			        'summary' => $errorContent
			    ]);
	        }


	        $file = $request->file('upload_student_profile');
			$action = $request->post('event');        
			$loggedInSchoolCode = \App\Models\School::find($schoolId)?->school_code;


	        $importData = new ImportStudentProfile($schoolId, $action, $userId,$logId ='');
			$dataArray = Excel::toArray($importData, $file);
			$totalRecords = count($dataArray[0]);
			$sheetData = $dataArray[0];


			$seenCombos = [];
			$excelDuplicates = 0;
			$uniqueInExcel = [];
			$excelDuplicatesData = [];
			$invalidRows = [];		    
			$validRows = [];

			foreach ($sheetData as $index => $row) {
		    	$errors = [];

		    	/* Check for empty rows */
		    	$isEmptyRow = true;
				foreach ($row as $cellValue) {
					if (trim((string)$cellValue) !== '') {
						$isEmptyRow = false;
						break;
					}
				}

				if ($isEmptyRow) {
					$invalidRows[] = array_merge($row, [
						'Row' => $index + 2,
						'Error' => 'Blank row found at row '. $index + 2 .' . Please Delete empty rows and try again.'
					]);
					continue;
				}

				/* Check Missing School Code and Admission number */
		    	$schoolCode = strtoupper(trim($row['school_code'] ?? ''));
				$admissionNo = strtoupper(trim($row['admissionnumber'] ?? ''));	

				if (empty($schoolCode)) {
			        $invalidRows[] = array_merge($row, [
			            'Row'   => $index + 1,
			            'Error' => 'School Code is missing.',
			        ]);
			        continue;
			    }
				if (empty($admissionNo)) {
			        $invalidRows[] = array_merge($row, [
			            'Row'   => $index + 2,
			            'Error' => 'Admission number is missing.',
			        ]);
			        continue;
			    }

			    $combo = $schoolCode . '|' . $admissionNo;
		        if (isset($seenCombos[$combo])) {
		            $excelDuplicates++;
		            $excelDuplicatesData[] = $row;
		            $invalidRows[] = array_merge($row, [
			            'Row' => $index + 2,
			            'Error' => 'Duplicate admission number with same school code found in Excel.',
			        ]);
			        continue;
		        } else {
		            $seenCombos[$combo] = true;
		            $uniqueInExcel[] = $row;
		        }

		        /* Validate School Code */
		        $school_code = trim($row['school_code'] ?? null);
		        if (empty($school_code)) {
				    $errors[] = "School code number is missing.";
				} else if ($school_code !== $loggedInSchoolCode) {
				    $errors[] = "School code does not match the logged-in school code";
				} else if (!preg_match('/^\S+$/', $school_code)) {
				    $errors[] = "School code should not contain whitespace";
				}

		        /* Validate Admission Number */
			    $admissionnumber = trim($row['admissionnumber'] ?? null);
			    if (empty($admissionnumber)) {
				    $errors[] = "Student Admission Number number is missing.";
				}else if (!preg_match('/^[a-zA-Z0-9\/\\\\-]+$/', $admissionnumber)) {
			        $errors[] = "Admission number can only contain letters, numbers, /, -, or \\ characters.";
			    }
		       
			    /* Validate Name */
			    $name = trim($row['name'] ?? null);			   
			    if (empty($name)) {
				    $errors[] = "Student Name is missing.";
				} else if (!preg_match('/^[a-zA-Z]+(?:[ .\'][a-zA-Z]+)*$/u', $name)) {
				    $errors[] = "Name should contain only letters, spaces, dots and apostrophes, and should not start with whitespace.";
				} else if (mb_strlen($row['name']) > 100) {
				    $errors[] = "Name should not exceed 100 characters and should not contain leading or trailing white spaces.";
				}

			    /* Validate Class */
			    $validRomanClasses = ['I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'];
			    $class = trim($row['class'] ?? null);
			    if (empty($class)) {
				    $errors[] = "Class is missing.";
				}else if (!in_array($class, $validRomanClasses)) {
			        $errors[] = "Class should must be a capital Roman numeral between I and XII only. Found: '{$class}'.";
			    }

			    /* Validate Gender */
			    $validGender = ['M', 'F','m', 'f', 'Male', 'Female', 'male','female','MALE','FEMALE'];
			    $gender = strtoupper(trim($row['gender'] ?? null));
			    if (empty($gender)) {
				    $errors[] = "Gender is missing.";
				}else if (!in_array($gender, $validGender)) {
			        $errors[] = "Gender should only be Male, Female, M, or F.";
			    }

			    /* Validate Section */
			    $section = trim($row['section'] ?? null);
			    if (empty($section)) {
				    $errors[] = "Section is missing.";
				}else if (!preg_match('/^[a-zA-Z0-9]+([ -][a-zA-Z0-9]+)*$/', $section)) {
					$errors[] = "Section can only contain letters, numbers, single spaces, and single hyphens.";
				}

			    /* Validate Roll Number */
			    $rollNo = trim($row['roll_no'] ?? null);
			    if (empty($rollNo)) {
				    $errors[] = "Roll Number is missing.";
				}else if (!preg_match('/^[0-9]+$/', $rollNo)) {
			        $errors[] = "Roll no. should be numeric value only";
			    }

			    /* Validate Date of Birth */				
				$dateValue = preg_replace('/[\s\x{00A0}]+/u', '', (string) $row['dob_ddmmyyyy'] ?? '');

		
				if ($dateValue === '') {
				    $errors[] = "Date of Birth is missing.";
				} elseif (is_numeric($dateValue)) {

				    try {
				        $carbonDate = Carbon::create(1899, 12, 30, 0, 0, 0)->addDays((int) round((float) $dateValue));
					    $validDate = $carbonDate->format('d-m-Y');
					    $dbDate = $carbonDate->format('Y-m-d');
					    \Log::debug('DOB serial converted', ['raw' => $dateValue, 'validDate' => $validDate, 'dbDate' => $dbDate]);
				    } catch (\Throwable $e) {
				        $errors[] = "Invalid Date of Birth '{$dateValue}'. Only DD-MM-YYYY or DD/MM/YYYY format is allowed.";
				    }
				} elseif (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $dateValue)) {
				    try {
				        $carbonDate = Carbon::createFromFormat('!d/m/Y', $dateValue);
				        if ($carbonDate && $carbonDate->format('d/m/Y') === $dateValue) {
				            $validDate = $carbonDate->format('d/m/Y');
				            $dbDate = $carbonDate->format('Y-m-d');
				        } else {
				            $errors[] = "Invalid Date of Birth '{$dateValue}'. Only DD-MM-YYYY or DD/MM/YYYY format is allowed.";
				        }
				    } catch (\Throwable $e) {
				        $errors[] = "Invalid Date of Birth '{$dateValue}'. Only DD-MM-YYYY or DD/MM/YYYY format is allowed.";
				    }
				} elseif (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $dateValue)) {
				    try {
				        $carbonDate = Carbon::createFromFormat('!d-m-Y', $dateValue);
				        if ($carbonDate && $carbonDate->format('d-m-Y') === $dateValue) {
				            $validDate = $carbonDate->format('d-m-Y');
				            $dbDate = $carbonDate->format('Y-m-d');
				        } else {
				            $errors[] = "Invalid Date of Birth '{$dateValue}'. Only DD-MM-YYYY or DD/MM/YYYY format is allowed.";
				        }
				    } catch (\Throwable $e) {
				        $errors[] = "Invalid Date of Birth '{$dateValue}'. Only DD-MM-YYYY or DD/MM/YYYY format is allowed.";
				    }
				} else {
				    $errors[] = "Invalid Date of Birth '{$dateValue}'. Only DD-MM-YYYY or DD/MM/YYYY format is allowed.";
				}



				$email = trim($row['email'] ?? null);
				if (empty($email)) {
					$errors[] = "Email is missing.";
				} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
					$errors[] = "Invalid Email format '{$email}'. Please enter a valid email like example@domain.com.";
				} else {
					// Extract domain
					$domain = strtolower(substr(strrchr($email, '@'), 1));
					// Check MX record
					if (!checkdnsrr($domain, 'MX')) {
						$errors[] = "Invalid email domain '{$domain}'. The domain does not have a valid mail server.";
					}
				}

			    /* Validate CWSN */
			    $is_pwd = trim($row['cwsn'] ?? null);
			    if (!in_array($is_pwd, ['YES', 'NO'], true)) {
					$errors[] = "Invalid 'cwsn' value '{$is_pwd}'. Allowed values: NO (Normal), YES (Person with disabilities).";
				}

			    /* Validate ApaarId */
			    $apaarId = trim($row['apaarid'] ?? null);
			    if ($apaarId !== '' && !preg_match('/^\d{12}$/', $apaarId)) {
					$errors[] = "Invalid 'apaarid'. Leave Apaar Id blank or fill exactly 12 digits.";
				}

			    if (!empty($errors)) {
			        $invalidRows[] = array_merge($row, [
			            'Row' => $index + 2,
			            'Error' => implode(' | ', $errors),
			        ]);
			    } else {
			        $validRows[] = $row;
			    }
		    }

		    // 2. Check which unique records exist in database
		    $dbDuplicates = [];
		    $paidDuplicates = [];
		    $chunkSize = 1000;

		    foreach(array_chunk($uniqueInExcel, $chunkSize) as $chunk){

		        $conditions = array_map(function($row) {
				    return [
				        'student_uid' => strtoupper(trim($row['admissionnumber'])),
				        'school_code' => strtoupper(trim($row['school_code'])),
				    ];
				}, $chunk);
				
		        /*
		        $alreadyPaid= DB::table('students')
		        ->where('school_id', (string) $schoolId)
		        ->where('academic_year', '2026-2027')
				->where('paymentStatus', 'paid')
		        ->where(function ($query) use ($conditions) {
				    foreach ($conditions as $condition) {
				        $query->orWhere(function ($subQuery) use ($condition) {
				            $subQuery->where('school_code', $condition['school_code'])
				                     ->where('student_uid', $condition['student_uid']);
				        });
				    }
				})
	            ->get(['school_code', 'student_uid as admissionnumber','student_name as name', 'gender','class_id as class', 'section_id as section','email_id as email','dob as dob_ddmmyyyy','rollno as roll_no']);
	            */


				$existing = DB::table('students')
		        ->where('school_id', (string) $schoolId)
		        ->where('academic_year', '2026-2027')
		        ->where(function ($query) use ($conditions) {
				    foreach ($conditions as $condition) {
				        $query->orWhere(function ($subQuery) use ($condition) {
				            $subQuery->where('school_code', $condition['school_code'])
				                     ->where('student_uid', $condition['student_uid']);
				        });
				    }
				})
	            ->get(['school_code', 'student_uid as admissionnumber','student_name as name', 'gender','class_id as class', 'section_id as section','email_id as email','dob as dob_ddmmyyyy','rollno as roll_no']);

	            $dbDuplicates = array_merge($dbDuplicates, $existing->toArray());
	            // $paidDuplicates = array_merge($paidDuplicates, $alreadyPaid->toArray());
		    }

		    $newRecordsCount = count($uniqueInExcel) - count($dbDuplicates);

		    /*
			if(count($paidDuplicates) > 0){
				
				$timestamp = now()->format('YmdHis');
				$duplicateFilename = "duplicate_records/{$loggedInSchoolCode}_{$timestamp}.json";
				Storage::disk('local')->put($duplicateFilename, json_encode($paidDuplicates));
				Session::put('duplicate_records_file', $duplicateFilename);

				$confirmButtonText = "OK";
				$buttonClass = 'btn-cancel';
				$summary = '<p>The Excel file contains details of '.$totalRecords.' students. Payment for '.count($paidDuplicates).' of these students has already been made through the Career Portal for your school.
				<br><strong>Therefore, overwriting the data for these students will not be possible. </strong> <br><a href="'.route('downloadDuplicates').'"> click to view</a></p>';
				return response()->json([
					'error' => 'error',
					'icon' => 'info',
					'title' => 'Invalid Data Found',
					'summary' => $summary
				]);
			}
			*/

		    /* Check for the same class */
		    $sameClassStudents = [];

		    $studentUids = collect($validRows)->pluck('admissionnumber')->map(fn($v) => strtoupper(trim($v)))
		    ->unique()->values()->toArray();

		    $previousStudents = DB::table('students')
		    ->where('school_id', (string)$schoolId)
		    ->where('academic_year', '2025-2026')
		    ->where('status', 'active')
		    ->whereIn('student_uid', $studentUids)
		    ->get([
		        'student_uid',
		        'student_name',
		        'class_id',
		        'section_id'
		    ])->keyBy('student_uid');


		    foreach ($validRows as $row) {

			    $admissionNo = strtoupper(trim($row['admissionnumber']));
			    $section = strtoupper(trim($row['section'] ?? ''));
			    $uploadedClass = trim($row['class']);
			    $newClassId = $this->romanToNumber($uploadedClass);

			    $oldStudent = $previousStudents[$admissionNo] ?? null;

			    if (!$oldStudent || !$newClassId) {
			        continue;
			    }

			    if ((int)$newClassId === (int)$oldStudent->class_id) {

			        $sameClassStudents[] = [
					    'school_code'         => $row['school_code'] ?? '',
					    'admissionnumber'     => $admissionNo,
					    'name'                => $row['name'] ?? '',
					    'gender'              => $row['gender'] ?? '',
					    'class'               => $uploadedClass,
					    'section'             => $section,
					    'roll_no'             => $row['roll_no'] ?? '',
					    'dob_ddmmyyyy'    	  => $row['dob_ddmmyyyy'] ?? '',
					    'email'               => $row['email'] ?? '',
					    'rpwd'                => $row['rpwd'] ?? '',
					    'apaarId'             => $row['apaarId'] ?? '',
					    'Error'              => 'Student will continue in same class and will be marked as failed in Academic Year 2025-2026.'
					];
			    }
			}


	        if($action == 'preview'){

	        	$summary = '';
	        	$sameClassSummary = '';

	    		$summary = 'The Excel file contains '.$totalRecords . ' records. Please review and confirm to proceed with the import.';
		        $confirmButtonText = "Yes, Import it!";
		        $buttonClass = 'btn-import';

				/* Validate Rows  */
		        if (!empty($invalidRows)) {

		        	$timestamp = now()->format('Ymd');
					$errorFilename = "invalid_excel/{$loggedInSchoolCode}_{$timestamp}.json";
					Storage::disk('local')->put($errorFilename, json_encode($invalidRows));
					Session::put('invalid_rows_file', $errorFilename);

					$summary = "<p>The Excel file contains ".$totalRecords." records, out of which " . count($invalidRows) . " rows have errors.<a href='".route('downloadInvalidData')."'> Click to view the errors</a>. Please correct them and upload the file again.</p>" ;

		           	return response()->json([
				    	'error' => 'error',
				        'icon' => 'info',
				        'title' => 'Invalid Data Found',
				        'summary' => $summary
				    ]);
				}


		        if ($excelDuplicates > 0) {
		        	$timestamp = now()->format('YmdHis');
		        	$duplicateFilename = "duplicate_records/{$loggedInSchoolCode}_{$timestamp}.json";
					Storage::disk('local')->put($duplicateFilename, json_encode($excelDuplicatesData));
					Session::put('duplicate_records_file', $duplicateFilename);

					$summary = '<p>The Excel file contains '.$totalRecords.' records with '.$excelDuplicates.' duplicate entries within the file	<a href="'.route('downloadDuplicates').'"> click to view</a></p>';
		        }

				

		        if(count($dbDuplicates) > 0){
		        	$timestamp = now()->format('YmdHis');
		        	$duplicateFilename = "duplicate_records/{$loggedInSchoolCode}_{$timestamp}.json";
					Storage::disk('local')->put($duplicateFilename, json_encode($dbDuplicates));
					Session::put('duplicate_records_file', $duplicateFilename);

		        	//Storage::disk('local')->put('duplicate_records.json', json_encode($duplicates));
		        	$confirmButtonText = "Overwrite it!";
		        	$buttonClass = 'btn-overwrite';
		        	$summary = '<p>The Excel file contains '.$totalRecords.' records including '.count($dbDuplicates).' entries already exist in database. <a href="'.route('downloadDuplicates').'"> click to view</a></p>';
		        }


		        if($excelDuplicates > 0 && count($dbDuplicates) > 0){

		        	$timestamp = now()->format('YmdHis');
		        	$duplicateFilename = "duplicate_records/{$loggedInSchoolCode}_{$timestamp}.json";
					Storage::disk('local')->put($duplicateFilename, json_encode($excelDuplicatesData));
					Session::put('duplicate_records_file', $duplicateFilename);

		        	$confirmButtonText = "Yes, Overwrite it!";
		        	$buttonClass = 'btn-overwrite';
		        	$summary = '<p>The Excel file contains '.$totalRecords.' records including '.count($dbDuplicates).'duplicate entries already exist in database and '.$excelDuplicates.' duplicate entries within the file	<a href="'.route('downloadDuplicates').'"> click to view</a></p>

	    			<div class="form-group mt-2">
	                    <label>Do you want to overwrite existing records?</label>
	                    <input type="radio" id="overwrite" name="importOption" value="override" data-id="Yes, Overwrite it!" checked>
	                    <label for="overwrite">Yes, Overwrite it</label><br>
	                    <input type="radio" id="skip" name="importOption" value="skipandimport" data-id="Skip & Import">
	                    <label for="skip">Skip Overwrite & Import New Records Only</label>
	                </div>';
		        }


		       	if(!empty($dbDuplicates) && $newRecordsCount > 0){

		       		$timestamp = now()->format('YmdHis');
		        	$duplicateFilename = "duplicate_records/{$loggedInSchoolCode}_{$timestamp}.json";
					Storage::disk('local')->put($duplicateFilename, json_encode($dbDuplicates));
					Session::put('duplicate_records_file', $duplicateFilename);

		        	$confirmButtonText = "Yes, Overwrite it!";
		        	$buttonClass = 'btn-overwrite';
		        	$summary = '<p>The Excel file contains '.$totalRecords.' records including '.count($dbDuplicates).' duplicate entries
	        			<a href="'.route('downloadDuplicates').'"> click to view</a></p>

	        			<div class="form-group mt-2">
	                        <label>Do you want to overwrite existing records?</label>
	                        <input type="radio" id="overwrite" name="importOption" value="override" data-id="Yes, Overwrite it!" checked>
	                        <label for="overwrite">Yes, Overwrite it</label><br>
	                        <input type="radio" id="skip" name="importOption" value="skipandimport" data-id="Skip & Import">
	                        <label for="skip">Skip Overwrite & Import New Records Only</label>
	                    </div>';

		        }


		        /* check duplicacy in db and new reocrds in excel */
		        if (!empty($dbDuplicates) && $newRecordsCount > 0 && !empty($sameClassStudents) ) { 
		        	$timestamp = now()->format('YmdHis');
		        	$duplicateFilename = "existing_records/{$loggedInSchoolCode}_{$timestamp}.json";
					
					Storage::disk('local')->put($duplicateFilename, json_encode($sameClassStudents));
					Session::put('existing_records_file', $duplicateFilename);
		        	
		        	$confirmButtonText = "Yes, Overwrite it!";
		        	$buttonClass = 'btn-overwrite';

		        	$summary = '
		        	<p>The Excel file contains <strong>'.$totalRecords.' records </strong> including '.count($dbDuplicates).' entries already present for 2026-2027 <a href="'.route('downloadDuplicates').'"> click to view</a></p>
		        	<p>and <strong>'.count($sameClassStudents).' students</strong>
				            were found continuing in the same class for the new academic session.
				            These students will be imported successfully but they will get marked as Failed. Please verify before proceeding.
				            <a href="'.route('existingStudents').'"> click to view</a> 
				        </p>

				        <div class="form-group mt-2">
	                        <label>Do you want to continue with this records?</label>
	                        <input type="radio" id="import" name="importOption" value="override" data-id="Yes, Overwrite it!" required>
	                    </div>';
				}

				/* Check same class students in 2026-2027 */
				if (!empty($sameClassStudents)) { 

		        	$timestamp = now()->format('YmdHis');
		        	$duplicateFilename = "existing_records/{$loggedInSchoolCode}_{$timestamp}.json";
					Storage::disk('local')->put($duplicateFilename, json_encode($sameClassStudents));
					Session::put('existing_records_file', $duplicateFilename);
		        	$confirmButtonText = "Yes, Import it!";
		        	$buttonClass = 'btn-overwrite';

	        		$summary = '
						<p>
							The uploaded Excel file contains <strong>'.$totalRecords.' records</strong>. 
							Among them, <strong>'.count($sameClassStudents).' students</strong> were identified as continuing in the same class for the new academic session.
						</p>

						<p>
							These students will be imported successfully; however, they will automatically be marked as <strong>Failed</strong>. 
							Please review and verify the details before proceeding with the import.
						</p>

						<p>
							<a href="'.route('existingStudents').'">
								Click to view
							</a>
						</p>
					';
				}



		       	return response()->json(['summary' => $summary,'icon' => 'info','cnfmText' => $confirmButtonText,'btnclass'=>$buttonClass]);



	        } else if($action == 'import' || $action == 'skipandimport'){

				$file = $request->file('upload_student_profile');
				$timestamp = now()->format('YmdHis');
				$filename = $loggedInSchoolCode . '_' . $timestamp . '.' . $file->getClientOriginalExtension();
				$storedPath = $file->storeAs('import_students', $filename);

				$uploadLog = \App\Models\StudentImportLog::create([
				    'school_id'  => $schoolId,
				    'user_id'    => $userId,
				    'file_path'  => $storedPath,
				    'filename'   => $filename,
				    'status'     => 'queued',
				    'action'     => $action,
				    'is_active'  => 'active',
				    'started_at' => now(),
				]);

				AuditHelper::log('upload_activity', $action);

				ProcessStudentImport::dispatch($schoolId, $action, $userId, $storedPath, $uploadLog->id)->onQueue('upload_test');

				DB::table('school_password_jobs')->updateOrInsert(
					['school_id' => $schoolId],
					[
						'status' => 'pending',
						'updated_at' => now(),
						'created_at' => now(),
					]
				);
	        	$summary = 'The import process has been initiated and queued. Kindly check after some time for the updated results.';
			    return response()->json(['summary' => $summary, 'icon' => 'success']);

	        } else if($action == 'override'){

				$file = $request->file('upload_student_profile');
				$timestamp = now()->format('YmdHis');
				$filename = $loggedInSchoolCode . '_' .$timestamp. '.' . $file->getClientOriginalExtension();
				$storedPath = $file->storeAs('import_students', $filename);

				$uploadLog = \App\Models\StudentImportLog::create([
				    'school_id'  => $schoolId,
				    'user_id'    => $userId,
				    'file_path'  => $storedPath,
				    'filename'   => $filename,
				    'status'     => 'queued',
				    'action'     => $action,
				    'is_active'  => 'active',
				    'started_at' => now(),
				]);

				AuditHelper::log('upload_activity', $action);

				ProcessStudentImport::dispatch($schoolId, $action, $userId, $storedPath, $uploadLog->id)->onQueue('upload_test');
				DB::table('school_password_jobs')->updateOrInsert(
					['school_id' => $schoolId],
					[
						'status' => 'pending',
						'updated_at' => now(),
						'created_at' => now(),
					]
				);
	        	$summary = 'The import process has been initiated and queued. Kindly check after some time for the updated results.';
			    return response()->json(['summary' => $summary, 'icon' => 'success']);	

	        }
	        
	    } catch (\Throwable $e) {
	   		
        	$errorMessage = 'Import failed';
	        $httpCode = 500;
	        
	        // Detect database lock errors
	        if (str_contains($e->getMessage(), 'Lock wait timeout') || str_contains($e->getMessage(), 'deadlock') || str_contains($e->getMessage(), 'lock conflict')) {	            
	            $errorMessage = 'The system is currently busy processing other requests. Please try again in a few moments.';
	            $httpCode = 423; 
	        }

	        DB::table('student_import_status')->where('school_id', $schoolId)->update(['status' => 'idle','updated_at' => now()]);
	        
	        \Log::error("Import Error for School_id ".$schoolId  .": " . $e->getMessage());

	        return response()->json([
		    	'error' => 'error',
		        'icon' => 'info',
		        'title' => $httpCode,
		        'summary' => $errorMessage
		    ]);

	    } 
	    /*finally {
	        DB::table('student_import_status')->where('school_id', $schoolId)->update(['status' => 'idle', 'updated_at' => now()]);
	    }*/
    }


    protected function romanToNumber($roman) {

	    $map = [
	        'I'   			=> 1,
	        'II'  			=> 2,
	        'III' 			=> 3,
	        'IV'  			=> 4,
	        'V'   			=> 5,
	        'VI'  			=> 6,
	        'VII' 			=> 7,
	        'VIII'			=> 8,
	        'IX'  			=> 9,
	        'X'   			=> 10,
	        'XI'  			=> 11,
	        'XII' 			=> 12,
			'Nursery' 		=> 14,
			'KG' 			=> 17,
			'Pre Nursery' 	=> 18,
			'LKG' 			=> 22,
			'UKG' 			=> 23,
	    ];

	    return $map[trim($roman)] ?? null;
	}


	public function downloadUploadedFile($logId) {

        $log = StudentImportLog::findOrFail($logId);
	    $filePath = $log->file_path; 

	    if (!$filePath || !Storage::disk('local')->exists($filePath)) {
	        abort(404, 'File not found.');
	    }

	    return Storage::disk('local')->download( $filePath, basename($filePath),
	        ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
	    );
    }

	public function generateIdCard(Request $request) {

		$request->validate([
            'student_ids'   => 'required|array',
            'student_ids.*' => 'integer|exists:students,id',
        ]);

        $studentIds = $request->input('student_ids', []);

		$students = DB::table('schools')
			->join('students','students.school_id', 'schools.id')
			->join('class','class.id', 'students.class_id')
			->select(
			'schools.school_name',
			'schools.logo',
			'schools.school_code',
			'schools.address',
			'schools.pincode',
			'students.student_name',
			'students.gender',
			'students.student_uid',
			'students.custom_class_id',
			'class.name as class_name',
			'students.section_id'
			)				
			->where('students.status', 'active')
	    	->whereIn('students.id', $studentIds)->get();
			
        $activeCount = DB::table('students')
            ->whereIn('id', $studentIds)
            ->where('status', 'active')
            ->count();

        if ($activeCount === 0) {
            return response()->json(['error' => true, 'message' => 'No active students found']);
        }
		$grouped = $students->groupBy(function ($student) {
			return $student->class_name . '_' . $student->section_id;
		});

		// Create a temporary ZIP file
		$zipFileName = 'student_I-Cards'. '.zip';
		$zipPath = tempnam(sys_get_temp_dir(), 'zip');
		$zip = new ZipArchive;
		$zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

		foreach ($grouped as $key => $group) {
			$first = $group->first();
			$className = preg_replace('/[^A-Za-z0-9\-]/', '-', $first->class_name);
			$sectionName = 'Section-' . $first->section_id;

			$pdf = PDF::loadView('school.generate.studentIcard', ['students' => $group]);
			$pdfContent = $pdf->output();
			$zip->addFromString("{$className}/{$sectionName}_student_icards.pdf", $pdfContent);
		}

		$zip->close();
		return response()->download($zipPath, $zipFileName)->deleteFileAfterSend(true);
		
    }

	public function addClassNomenclature(Request $request){
		
		$classes = $request->input('classes', []);
		$created = [];

		$userId = Auth::id();
		$schoolId = DB::table('school_reference')->where('school_user_id', $userId)->where('status', 1)->value('school_id');

		// Loop over submitted classes
		foreach ($classes as $class) {
			if (!isset($class['id']) || !isset($class['nomenclature'])) {
				continue; // skip incomplete entries
			}

			// Check if the class already exists for this school
			$existing = ScustomClass::where('school_id', $schoolId)->where('class_id', $class['id'])->first();

			if (!$existing) {
	
				$maxValue = ScustomClass::max('orders') ?? 0;
				$newClass = new ScustomClass();
				$newClass->school_id = $schoolId;
				$newClass->class_id = $class['id'];
				$newClass->section = 'A';     //default section A
				$newClass->nomenclature = $class['nomenclature'];
				$newClass->orders = $maxValue;
				$newClass->status = 1;
				$newClass->save();

				$created[] = [
					'id' => $newClass->class_id,
					'nomenclature' => $newClass->nomenclature
				];
			}
		}

		return response()->json([
			'status' => 'success',
			'message' => count($created) . ' class(es) created.',
			'createdClasses' => $created
		]);
	}

	public function deleteSelectedClass(Request $request) {

    	$classId = $request->input('class_id');
    	$userId = Auth::user()->id;
		$schoolId = DB::table('school_reference')->where('school_user_id',$userId)->where('status', 1)->value('school_id');
	    $deleted = \DB::table('custom_classes')->where('class_id', $classId)->where('school_id', $schoolId ?? null)->delete();

	    if ($deleted) {
	        return response()->json(['success' => true]);
	    } else {
	        return response()->json(['success' => false, 'message' => 'Class not found or already deleted.']);
	    }
    }
	
	public function resetSelectedClass(Request $request) {

	    $userId = Auth::user()->id;
		$schoolId = DB::table('school_reference')->where('school_user_id',$userId)->where('status', 1)->value('school_id');
	    DB::table('custom_classes')->where('school_id', $schoolId)->delete();
	    return response()->json(['success' => true]);
	}

	
	public function DOTNETREPORT(Request $request) 
	{
		
		$userId = Auth::user()->id;
		$schoolId = DB::table('school_reference')->where('school_user_id',$userId)->where('status', 1)->value('school_id');
		
		#echo "<pre>";
		#print_r($schoolId);
		#die("----change the detail----");
			
		
		$pID = $request->query('p');
		$pID = $pID ?? 1;
		#$name   = "RelayAuth";
		#$value  = $this->generateRandomString();
		#$domain = "goforfit.in";
		
		$cookieValue = $request->cookie('my_cookie_dot');
		
	
		#$cookienm = base64_encode(base64_encode($ck_name));
		#$cookievl = base64_encode(base64_encode($ck_value));
		#$cookiedm = base64_encode(base64_encode($ck_domain));
		//$url ="https://view.goforfit.in/relay/validate.aspx?uname=principal.pragyanam&utype=3&pid=1&cval=$value";

		/*$oneMonth = 60 * 24 * 30;
		Cookie::queue('name', $name, $oneMonth);
		Cookie::queue('value', $value, $oneMonth);
		Cookie::queue('domain', $domain, $oneMonth);*/

		//return redirect()->away($url);
		if($schoolId == 2823)
		{
			//die('---first inside---');
		 $plaintext = 'uname=principal.pragyanam&utype=3&pid='.$pID.'&cval='.$cookieValue;
        }
		
		if($schoolId == 2824)
		{
			//die('----second inside---');
		 $plaintext = 'uname=ncsprincipal&utype=3&pid='.$pID.'&cval='.$cookieValue;
        }
		$encrypt_url = $this->GetEncryptedURL($plaintext ?? '');
			
		// Create the cookie
		#$cookie = cookie('my_cookie_dot', $value, 60, '/', $domain, true, false, false, 'None');

		/*return response('Cookie is set')->cookie($cookie)->withHeaders([
		'Location' => $encrypt_url
		])->setStatusCode(302);*/
		
		//return response(view('school.managestudent', compact('title', 'classes', 'check', 'classList')))
		//->cookie($cookie);
		
		$title = 'Fitness Assessment';
		if($pID  == 1)
			$title = 'Fitness Assessment';
		elseif($pID  == 2)
			$title = 'Age Wise Performance';
		elseif($pID  == 3)
			$title = 'Institute Wise Performance';
		else
			$title = 'Top Performers';			
		
		return view('school.reports', compact('title', 'encrypt_url'));
		
	}
	
	
	private function GetEncryptedURL($plaintext)
	{
		
		$password = '12345678901';
		$method   = 'aes-256-cbc';

		// Must be exact 32 chars (256 bit)
		$password = substr(hash('sha256', $password, true), 0, 32);
		#echo "Password:" . $password . "\n";

		// IV must be exact 16 chars (128 bit)
		$iv = chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0);

		// av3DYGLkwBsErphcyYp+imUW4QKs19hUnFyyYcXwURU=
		$encrypted = base64_encode(openssl_encrypt($plaintext, $method, $password, OPENSSL_RAW_DATA, $iv));

		// My secret message 1234
		#$decrypted = openssl_decrypt(base64_decode($encrypted), $method, $password, OPENSSL_RAW_DATA, $iv);

		#echo 'plaintext=' . $plaintext . "\n";
		#echo 'cipher=' . $method . "\n";
		#echo 'encrypted to: ' . $encrypted . "\n";
		#echo 'decrypted to: ' . $decrypted . "\n\n";
		
		
		#$decrypted = openssl_decrypt(base64_decode($encrypted), $method, $password, OPENSSL_RAW_DATA, $iv);
	
		$url ="https://view.goforfit.in/relay/validate.aspx?edata=$encrypted";
		
		return $url; 
		
	}
	
	private function generateRandomString($length = 5) 
	{
		$characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
		$charactersLength = strlen($characters);
		$randomString = '';

		for($i = 0; $i < $length; $i++) 
		{
			$randomString .= $characters[random_int(0, $charactersLength - 1)];
		}

		return $randomString;
	}
	

	/**
	 * View For Fms Report.
	 * */
	public function FMSReport(Request $request)
	{
		
		$title         = 'FMS Development';
		$userId        =  \Auth::id();
		#$userDetail   =  Auth::user();
		$role_id       =  \Auth::user()->role_id;
		
		$schoolId = 0;
		if($role_id == 3)
		{
			$schoolId = DB::table('school_trainers')->where('trainer_id',$userId)->where('status', 1)->pluck('school_id');
		}
		else if($role_id == 4)
		{
			$schoolId = DB::table('school_reference')->where('school_user_id',$userId)->where('status', 1)->value('school_id');
		}
		else
		{
			die('--you dont have access for this panel. sorry for inconvenation--');
		}
		
		
		if($schoolId == 2823)
		{
	
			$classes = DB::table('custom_classes')
			->join('class','class.id','=','custom_classes.class_id')
			->select('custom_classes.id','class_id','section','class.name AS classname')
			->WhereIn('school_id', array($schoolId))
			->where('custom_classes.status','1')
			//->where('custom_classes.id','<=','10')
			->orderBy('custom_classes.orders', 'ASC')
			->get();
			
			
		}
		
		
		if($schoolId == 2824)
		{
		
		 $classes = DB::table('custom_classes')
		->join('class','class.id','=','custom_classes.class_id')
		->select('custom_classes.id','class_id','section','class.name AS classname')
		->WhereIn('school_id', array($schoolId))
		->where('custom_classes.status','1')
		//->where('custom_classes.id','<=','10')
		->orderBy('custom_classes.orders', 'ASC')
		->get();
		
		}

		if(empty($classes)){
			$classes = [];
		}

		
		return view('school.fms-report-show-students', compact('title', 'schoolId', 'classes'));
		
	}
	
	/**
	 * Fetch Students Details based on selected class.
	 * */
	public function getStudentAccordingToClass(Request $request)
	{
		$year = date('Y');
		$month = date('m');
		$academicYear = ($month >= 4)
			? $year . '-' . ($year + 1)
			: ($year - 1) . '-' . $year;

		$SstudentDetail = Sstudent::where('school_id', $request->school_id)
		->where('custom_class_id', $request->custom_class_id)
		->where('academic_year', $academicYear)->get();

		if(count($SstudentDetail)>0)
		{
			return Response::json(array('success'=>true, 'studentList'=>$SstudentDetail));
		}
		else
		{
			return Response::json(array('success'=>false, 'studentList'=>''));
		}
		
	}
	
	/**
	 * View FMS Report.
	 * */
	public function SchoolFMSskillReport(Request $request)
	{
		//die('---change the detail1---');
		$title        = 'FMS Development';
		$studentId    = $request->query('studentId');
		
		$studentInfo = DB::table('students')
		->join('schools', 'schools.id', '=' , 'students.school_id')
		->where('students.id', $studentId)
		->select('students.*','schools.school_name')
		->first();


		$ReportDetails = DB::table('skillreport_skilltype_termtype_mapping as reportMapping')
        ->join('skill_reports', 'skill_reports.id', '=', 'reportMapping.skill_report_id')
        ->join('skill_types', 'skill_types.id', '=', 'reportMapping.skill_type_id')
        ->join('term_types', 'term_types.id', '=', 'reportMapping.term_type_id')
        ->select('reportMapping.*', 'skill_reports.skill_name', 'skill_type_name', 'description', 'term_name')
        ->where('student_id', $studentId)
        ->where('reportMapping.status', 1)
        ->whereIn('reportMapping.skill_report_id', [1, 2, 3, 4])
        ->orderBy('reportMapping.skill_type_id', 'ASC')
        ->get()
        ->groupBy('skill_report_id');
	

		$ReportDetail1 = $ReportDetails->get(1, collect());
		$ReportDetail2 = $ReportDetails->get(2, collect());
		$ReportDetail3 = $ReportDetails->get(3, collect());
		$ReportDetail4 = $ReportDetails->get(4, collect());
		
		return view('school.fms-report', compact('title', 'studentInfo', 'ReportDetail1', 'ReportDetail2', 'ReportDetail3', 'ReportDetail4'));
	}
	
	/**
	 * Download FMS Report.
	 * */
	public function SchoolFMSskillReportPDF(Request $request)
	{
			//die('---change the detail1-222---');
		   //try {
			$title        = 'FMS Development';
			$studentId    = $request->query('studentId');
			
			$studentInfo = DB::table('students')
			->join('schools', 'schools.id', '=' , 'students.school_id')
			->where('students.id', $studentId)
			->select('students.*','schools.school_name', 'schools.logo')
			->first();

	
		
			$ReportDetails = DB::table('skillreport_skilltype_termtype_mapping as reportMapping')
			->join('skill_reports', 'skill_reports.id', '=', 'reportMapping.skill_report_id')
			->join('skill_types', 'skill_types.id', '=', 'reportMapping.skill_type_id')
			->join('term_types', 'term_types.id', '=', 'reportMapping.term_type_id')
			->select('reportMapping.*', 'skill_reports.skill_name', 'skill_type_name', 'description', 'term_name')
			->where('student_id', $studentId)
			->where('reportMapping.status', 1)
			->whereIn('reportMapping.skill_report_id', [1, 2, 3, 4])    //C1, c2, c3, c4
			->orderBy('reportMapping.skill_type_id', 'ASC')
			->get()
			->groupBy('skill_report_id');
			
			
			$ReportDetail1 = $ReportDetails->get(1, collect());
			$ReportDetail2 = $ReportDetails->get(2, collect());
			$ReportDetail3 = $ReportDetails->get(3, collect());
			$ReportDetail4 = $ReportDetails->get(4, collect());
			
			// echo "<pre>";
			// print_r($ReportDetail1);
			// die('----hello india----');
			
			
			
		
		
		//return view('school.fms-report-pdf', compact('title', 'studentInfo', 'ReportDetail1', 'ReportDetail2', 'ReportDetail3', 'ReportDetail4'));
	
		$pdf = PDF::loadView('school.fms-report-pdf', compact('title', 'studentInfo', 'ReportDetail1', 'ReportDetail2', 'ReportDetail3', 'ReportDetail4'));
		$titlepdf        = 'FMS-Report';
		return $pdf->stream($titlepdf.'-'.$studentId.'.pdf');
		
		/*} 
		catch(\Exception $e) 
		{
			return response()->json(['message' => 'An error occurred while generating the report. Please try again later.'], 500);
        }*/
		
		
	
	}
	
	
	/**
	 * Download All FMS Report Class-Wise. 
	 * */
	public function multiplePDFDOwnload(Request $request) {
		

		$SstudentDetail = Sstudent::where('school_id', $request->school_id)->where('custom_class_id', $request->custom_class_id)->get();
		$pdfFiles = [];
		
		
		$classSectionInfo = DB::table('custom_classes')
			->join('class', 'class.id', '=' , 'custom_classes.class_id')
			->where('custom_classes.id', $request->custom_class_id)
			->select('class.name','custom_classes.section')
			->first();
			
		$ClassSection =	$classSectionInfo->name.'-'.$classSectionInfo->section;
	
		$title  = 'FMS Development';


		// Loop through your data and generate PDFs
		foreach ($SstudentDetail as $index => $data) 
		{
				
			$studentInfo = DB::table('students')
			->join('schools', 'schools.id', '=' , 'students.school_id')
			->where('students.id', $data->id)
			->select('students.*','schools.school_name', 'schools.logo')
			->first();
			
			
			$ReportDetails = DB::table('skillreport_skilltype_termtype_mapping as reportMapping')
			->join('skill_reports', 'skill_reports.id', '=', 'reportMapping.skill_report_id')
			->join('skill_types', 'skill_types.id', '=', 'reportMapping.skill_type_id')
			->join('term_types', 'term_types.id', '=', 'reportMapping.term_type_id')
			->select('reportMapping.*', 'skill_reports.skill_name', 'skill_type_name', 'description', 'term_name')
			->where('student_id', $data->id)
			->where('reportMapping.status', 1)
			->whereIn('reportMapping.skill_report_id', [1, 2, 3, 4])
			->orderBy('reportMapping.skill_type_id', 'ASC')
			->get()
			->groupBy('skill_report_id');


			$ReportDetail1 = $ReportDetails->get(1, collect());
			$ReportDetail2 = $ReportDetails->get(2, collect());
			$ReportDetail3 = $ReportDetails->get(3, collect());
			$ReportDetail4 = $ReportDetails->get(4, collect());
		
		
			// Initialize DOMPDF
			$dompdf = new Dompdf();

			// Load your view or HTML content
			$html = view('school.fms-report-pdf', compact('title', 'studentInfo', 'ReportDetail1', 'ReportDetail2', 'ReportDetail3', 'ReportDetail4'))->render();
			$dompdf->loadHtml($html);

			// Render the PDF
			$dompdf->render();

			// Store the PDF file temporarily
			$output = $dompdf->output();
			$pdfFileName = $data->student_name."_{$data->student_uid}.pdf";
			Storage::put("temp/{$pdfFileName}", $output);

			// Keep track of the file path
			$pdfFiles[] = storage_path("app/temp/{$pdfFileName}");
			
			//die('---reach here---');
	
		}
		
		
		// Call function to create ZIP file
		return $this->createZipAndDownload($pdfFiles, $ClassSection);
		
	}
	
	
	/**
	 * Convert the mulitple file into Zip.
	 * */
	private function createZipAndDownload($pdfFiles, $ClassSection)
	{
		$zipFileName = $ClassSection.'.'.'zip';
		$zip = new ZipArchive();

		//Path where the zip file will be temporarily stored
		$zipFilePath = storage_path("app/temp/{$zipFileName}");

		if ($zip->open($zipFilePath, ZipArchive::CREATE) === TRUE) 
		{
			//Add each PDF file to the ZIP archive
			foreach ($pdfFiles as $pdfFile) 
			{
				$fileName = basename($pdfFile); // Extract the file name
				$zip->addFile($pdfFile, $fileName);
			}

			// Close the ZIP archive
			$zip->close();
		}

		// Download the ZIP file
		return response()->download($zipFilePath)->deleteFileAfterSend(true);
	}
   

   	/**
   	 * Note: Static data has been used for the categorization of sports. This may need to be updated in the future if additional sports categories are introduced.
   	 * */
   	public function MapSports(Request $request){

		$title = 'Map Sports';	 
		$SchoolUserId  =  \Auth::id();
		$school_id = DB::table('school_reference')->where('school_user_id',$SchoolUserId)->where('status', 1)->value('school_id');
		$school = School::with('sports')->findOrFail($school_id);
		$skills = DB::table('skillareas')->where('status', 1)->where('id', '<>', 8)->get();

		// Handle AJAX request

		$fms_sports_id = ['19', '20', '21'];

	    if ($request->ajax()) {        

	        if ($request->skill_id == 1) {
	            $sports = Sport::where('display_for','=', 'school')->whereIn('id', $fms_sports_id)->orderBy('name')->get();
	        } elseif ($request->skill_id == 2) {
	        	$sports = Sport::where('display_for','=', 'school')->whereNotIn('id', $fms_sports_id)->orderBy('name')->get();
	        } else {
	            $sports = Sport::where('display_for','=', 'school')->orderBy('name')->get();
	        }

	        // Assign category to each sport
		    foreach ($sports as $sport) {
		        if (in_array($sport->id, $fms_sports_id)) {
		            $sport->category = 'Fundamental Movement Skills';
		        } else {
		            $sport->category = 'Specialised Sports Coaching';
		        }
		    }

	        $mappedSports = $school->sports->pluck('id')->toArray();
	        $alwaysChecked = $fms_sports_id;

	        $html = '';
	        foreach ($sports as $index => $sport) {
	            $isChecked = in_array($sport->id, $mappedSports) || in_array($sport->id, $alwaysChecked) ? 'checked' : '';
	            $category = $sport->category ?? 'N/A';

	            $html .= '<tr>';
	            $html .= '<td>' . ($index + 1) . '</td>';
	            $html .= '<td>' . htmlspecialchars($sport->name) . '</td>';
	            $html .= '<td>' . htmlspecialchars($category) . '</td>';
	            $html .= '<td class="text-center">';
	            $html .= '<input type="checkbox" name="sports[]" value="' . $sport->id . '" ' . $isChecked . '>';
	            $html .= '</td>';
	            $html .= '</tr>';
	        }

	        return response()->json(['html' => $html]);
	    }

		$sports = Sport::where('display_for','=', 'school')->orderBy('name', 'ASC')->get();
		foreach ($sports as $sport) {
		    if (in_array($sport->id, $fms_sports_id)) {
		        $sport->category = 'Fundamental Movement Skills';
		    } else {
		        $sport->category = 'Specialised Sports Coaching';
		    }
		}

		return view('school.map-sports', compact('title','sports','school','skills'));
	}

	public function SaveMappedSports(Request $request, $id){

		$request->validate([
			'sports' => 'required|exists:sports,id',
			'sports' => 'required|array',
			'sports.*' => 'exists:sports,id',
        ]);

		$SchoolUserId  =  \Auth::id();
		$school_id = DB::table('school_reference')->where('school_user_id',$SchoolUserId)->where('status', 1)->value('school_id');
		$school = School::findOrFail($school_id);

		$filteredSports = collect($request->sports)
        ->reject(fn($sport_id) => in_array($sport_id, [19, 20 ,21]))
        ->values()
        ->all();

		$syncData = [];
		foreach ($filteredSports  as $sport_id) {
		    $syncData[$sport_id] = ['skill_id' => 2];
		}

		$school->sports()->sync($syncData);
		
		// echo"<pre>";print_r($school);exit();
		return redirect()->back()->with('success', 'Sports Mapped successfully!');
	}



	/**
     * Manage Trainers.
     * */
	public function RegisterTrainer(Request $request){

        $state = State::where('id', $request->state)->first();          
        $district = District::where('id', $request->district)->first();


        $validator = Validator::make($request->all(), [
			'trainerName' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z]+\.?(?:[ .\'][a-zA-Z]+)*$/'],
            'gender' => 'required|in:Male,Female,Transgender',
            'qualification' => 'required|string|regex:/^[a-zA-Z0-9\s.,\-&\/()]+$/|max:255',
            'email' => 'required|email:rfc,dns|unique:users,email',
            'mobile' => 'required|unique:users,phone|digits:10',
            'state' => 'required|integer|exists:states,id',
            'district' => 'required|integer|exists:districts,id',
            'city' => 'required|string|max:255',
            'block' => 'required|string|max:255',
            'address' => 'required|string|max:500',
            'marketing_consent' => 'accepted',
            'privacy_policy' => 'accepted',
            'term_condition' => 'accepted',
            'dob' => ['required', 'date', 'after_or_equal:start_date',
                function ($attribute, $value, $fail) use ($request) {
                    $dob = \Carbon\Carbon::parse($value);  $age = $dob->age;

                    if ($request->has('term_condition') && $age < 18) {
                        $fail('You must be at least 18 years old to accept the Terms and Conditions.');
                    }
                }],
        ]);


        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }


        $dob = $request->post('dob');
        $password = str_replace('-', '', $dob);

        $teacher = Teacher::create([
            'name' => $request->trainerName,
            'email' => $request->email,
            'phone' => $request->mobile,
            'position' => 'Trainer',
            'role_id' => 3,
            'status'  => 1,
            'password' => Hash::make($password),
        ]);

        if($teacher){ 
            $usermeta = new Usermeta();
            $usermeta->user_id = $teacher->id;
            $usermeta->state = $state->name;
            $usermeta->state_id = $state->id;
            $usermeta->district = $district->name;
            $usermeta->district_id = $district->id;
            $usermeta->city = $request->city;
            $usermeta->school_name = null;
            $usermeta->school_id = null;
            $usermeta->created_by = Auth::user()->id ?? null;
            $usermeta->class = null;
            $usermeta->subject = null;
            $usermeta->qualification = $request->qualification;
            $usermeta->dob = $request->dob;
            $usermeta->achievement = $request->achievement ?? null;
            $usermeta->gender = $request->gender;    
            $usermeta->save();
        }



        $school_id = DB::table('school_reference')->where('school_user_id', auth()->id())->value('school_id');
	    $exists = DB::table('school_trainers')->where('trainer_id', $request->trainer_id)->where('school_id', $school_id)->exists();
	    if ($exists) {
	        return response()->json(['message' => 'Trainer is already mapped to this school.'], 200);
	    }

	    // Insert mapping
	    DB::table('school_trainers')->insert([
	        'trainer_id' => $teacher->id,
	        'school_id' => $school_id,
	        'status' => 0,
	        'created_at' => now(),
	        'updated_at' => now(),
	        'mapped_on'  => now(),
	    ]);

        $teacher->save();
        $serial = str_pad($teacher->id, 7, '0', STR_PAD_LEFT);
        $self_registrationId = 'GFFT' . $serial;
        $teacher->update(['self_registrationId' => $self_registrationId]);

        /*
        $recipient = [
            'email' => $teacher->email,
            'name' => $teacher->name,
        ];
        $subject = 'Welcome to GoForFit, '. $teacher->name .' – Your Registration Is Successful!';
        $htmlContent = $view->make('emails.self_registration_mail', [
            'user' => $teacher,
            'password' => $password,
            'registrationId' => $self_registrationId,
        ])->render();

        $emailService->send($recipient, $subject, $htmlContent);
        */

        return back()->with('success', 'Trainer saved successfully!');
    }

    public function getDistrictList(Request $request) {

        $stateId = $request->post('stateId');
        $cities = District::where('state_id', $stateId)->get(['id', 'name']);
        return response()->json($cities);
    }



	public function MapTrainer(Request $request) {

		$title = 'Manage Trainer';	
		$SchoolUserId  =  \Auth::id();
		$school_id = DB::table('school_reference')->where('school_user_id',$SchoolUserId)->where('status', 1)->value('school_id');
		
		$mappedTrainers = DB::table('school_trainers as map')
	    ->join('users as u', 'u.id', '=', 'map.trainer_id')
	    ->where('map.school_id', $school_id)
	    ->select('u.id','u.self_registrationId as self_registrationId','u.name', 'u.email','u.phone', 
	        DB::raw("CASE WHEN map.status = 1 THEN 'Mapped' ELSE 'Un-Mapped' END as status")
	    )->get();


        // echo "<pre>"; print_r($mappedTrainers);exit();

		if($request->ajax()){

			$validated = $request->validate([
		        'trainer_id' => ['required', 'integer', 'exists:users,id'],
		    ]);

		    abort_unless($school_id, 403);
		    $school = School::findOrFail($school_id);
		    $trainer = User::where('role_id', 3)->findOrFail($validated['trainer_id']);
		    $mapping = DB::table('school_trainers')
		        ->where('trainer_id', $trainer->id)
		        ->where('school_id', $school_id)
		        ->first();

		    if ($mapping && (int) $mapping->status === 1) {
		        return response()->json(['message' => 'Trainer is already mapped to this school.'], 200);
		    }

		    DB::transaction(function () use ($mapping, $school, $school_id, $trainer): void {
		        if ($mapping) {
		            DB::table('school_trainers')
		                ->where('trainer_id', $trainer->id)
		                ->where('school_id', $school_id)
		                ->update([
		                    'status' => 1,
		                    'updated_at' => now(),
		                    'mapped_on' => now(),
		                ]);
		        } else {
		            DB::table('school_trainers')->insert([
		                'trainer_id' => $trainer->id,
		                'school_id' => $school_id,
		                'status' => 1,
		                'created_at' => now(),
		                'updated_at' => now(),
		                'mapped_on' => now(),
		            ]);
		        }

		        $trainer->notify(new TrainerSchoolMappingStatusChanged(
		            (int) $school->id,
		            (string) $school->school_name,
		            'mapped',
		        ));
		    });

			return response()->json(['message' => 'Trainer mapped successfully!'], 200);
		}

        $state_list  = State::orderBy('name', 'asc')->get();   
        $cities = District::orderBy('name', 'asc')->get(['id', 'name']);
        return view('school.map-trainer', compact('title','mappedTrainers','state_list','cities'));
	}



	public function UnMapTrainer(Request $request) {

	    $title = 'DeActivate Trainer';
	    $schoolUserId = auth()->id();
	    $school_id = DB::table('school_reference')->where('school_user_id', $schoolUserId)->where('status', 1)->value('school_id');

	    if ($request->ajax()) {

	        $validated = $request->validate([
	            'trainer_id' => ['required', 'integer', 'exists:users,id'],
	        ]);

	        abort_unless($school_id, 403);
	        $school = School::findOrFail($school_id);
	        $trainer = User::where('role_id', 3)->findOrFail($validated['trainer_id']);
	        $trainerId = $trainer->id;
	        $exists = DB::table('school_trainers')->where('trainer_id', $trainerId)->where('school_id', $school_id)->where('status', 1)->exists();

	        if ($exists) {

	            DB::transaction(function () use ($school, $school_id, $trainer, $trainerId): void {
	                DB::table('school_trainers')->where('trainer_id', $trainerId)->where('school_id', $school_id)
	                    ->update([
	                        'status' => 0,
	                        'updated_at' => now(),
	                        'unmapped_on' => now(),
	                    ]);

	                $trainer->notify(new TrainerSchoolMappingStatusChanged(
	                    (int) $school->id,
	                    (string) $school->school_name,
	                    'unmapped',
	                ));
	            });

	            return response()->json(['message' => 'Trainer unmapped successfully!'], 200);
	        } else {
	            return response()->json(['message' => 'Trainer mapping not found.'], 404);
	        }
	    }
	}

	public function RemoveTrainer(Request $request) {

		if($request->ajax()){

			$validated = $request->validate([
				'trainer_id' => ['required', 'integer', 'exists:users,id'],
			]);
			$school_id = DB::table('school_reference')
				->where('school_user_id', auth()->id())
				->where('status', 1)
				->value('school_id');

			abort_unless($school_id, 403);
			$school = School::findOrFail($school_id);
			$trainer = User::where('role_id', 3)->findOrFail($validated['trainer_id']);
			$mapping = DB::table('school_trainers')
				->where('school_id', $school_id)
				->where('trainer_id', $trainer->id)
				->first();

			abort_unless($mapping, 404);

			DB::transaction(function () use ($school, $school_id, $trainer): void {
				DB::table('school_trainers')
					->where('school_id', $school_id)
					->where('trainer_id', $trainer->id)
					->delete();

				$trainer->notify(new TrainerSchoolMappingStatusChanged(
					(int) $school->id,
					(string) $school->school_name,
					'unmapped',
				));
			});

		    return response()->json(['message' => 'Trainer Removed successfully!'], 200);
		}

	}

	public function autocomplete(Request $request) {
	    $query = $request->get('term');
	    $result = [];

		$schoolUserId = auth()->id();
	    $school_id = DB::table('school_reference')->where('school_user_id', $schoolUserId)->where('status', 1)->value('school_id');		
	    $dbQuery = DB::table('users')->where('self_registrationId','<>', null );


	    if (strpos($query, '@') !== false) {
	       
	        $trainers = $dbQuery->where('email', 'like', "%{$query}%")->limit(10)->get();
	        foreach ($trainers as $trainer) {
				$trainer_id = $trainer->id;
				$activated = DB::table('school_trainers')->where('trainer_id',$trainer_id)->where('school_id',$school_id)->where('status',1)->exists();
				$maskedMobile = str_repeat("X", strlen($trainer->phone) - 4) . substr($trainer->phone, -4);
				$result[] = [
	                'label' => $trainer->name, 
	                'value' => $trainer->name,
	                'userid' => $trainer->id,
	                'id'    => $trainer->self_registrationId,
	                'name'  => $trainer->name,
	                'email' => $this->maskEmail($trainer->email),
	                'phone' => $maskedMobile,
					'activated'=>$activated,
	            ];
	        }

	    } elseif (preg_match('/^GFFT[0-9\-]*$/i', $query)) {
	        // $trainers = DB::table('users')->where('self_registrationId', 'like', "%{$query}%")->limit(10)->get();

	        $trainers = $dbQuery->where('self_registrationId', 'like', "%{$query}%")->limit(10)->get();

	        foreach ($trainers as $trainer) {
				$trainer_id = $trainer->id;
				$activated = DB::table('school_trainers')->where('trainer_id',$trainer_id)->where('school_id',$school_id)->where('status',1)->exists();
				$maskedMobile = str_repeat("X", strlen($trainer->phone) - 4) . substr($trainer->phone, -4);
				$result[] = [
	                'label' => $trainer->name, 
	                'value' => $trainer->name,
	                'userid' => $trainer->id,
	                'id'    => $trainer->self_registrationId,
	                'name'  => $trainer->name,
	                'email' => $this->maskEmail($trainer->email),
	                'phone' => $maskedMobile,
					'activated'=>$activated,
	            ];
	        }

	    } else {
 
	        // $trainers = DB::table('users')->where('name', 'like', "%{$query}%")->limit(10)->get();
	        $trainers = $dbQuery->where('name', 'like', "%{$query}%")->limit(10)->get();
			
	        foreach ($trainers as $trainer) {
				$trainer_id = $trainer->id;
				$activated = DB::table('school_trainers')->where('trainer_id',$trainer_id)->where('school_id',$school_id)->where('status',1)->exists();
				$maskedMobile = str_repeat("X", strlen($trainer->phone) - 4) . substr($trainer->phone, -4);
				$result[] = [
	                'label' => $trainer->name, 
	                'value' => $trainer->name,
	                'userid' => $trainer->id,
	                'id'    => $trainer->self_registrationId,
	                'name'  => $trainer->name,
	                'email' => $this->maskEmail($trainer->email),
	                'phone' => $maskedMobile,
					'activated'=>$activated,
	            ];
	        }
	    }

	    return response()->json($result);
	}

	public function maskEmail($email) {
		$parts = explode("@", $email);
		$name = $parts[0];
		$domain = $parts[1];

		$visible = substr($name, 0, 4);
		$masked = str_repeat("*", max(0, strlen($name) - 4));

		return $visible . $masked . '@' . $domain;
	}


	/**
	 * Date : 19-09-2025
	 * Function To Generate Students Credentials.
	 * */
	
	public function generateCredentials(Request $request) {
	 
	    $request->validate([
	        'student_ids'   => 'required|array',
	        'student_ids.*' => 'integer|exists:students,id',
	        'export_type'   => 'sometimes|in:excel,pdf,json',
	        'select_all'    => 'boolean'
	    ]);

	    $studentIds = $request->input('student_ids', []);
	    $exportType = $request->input('export_type', 'excel');

		$activeCount = DB::table('students')->whereIn('id', $studentIds)
                    ->where('status', 'active')
                    ->count();


		if ($activeCount === 0) {
			return response()->json(['error' => false,'message' => 'No active students']);
		}

	    if ($exportType === 'excel') {
	        return Excel::download(new StudentsCredentialsExport($studentIds), 'students-credentials.xlsx');
	    }

	    return response()->json([
	        'message' => 'Unsupported export type.',
	        'export_type' => $exportType,
	        'student_ids_count' => count($studentIds)
	    ], 400);
	}

	public function generateClassSectionCredentials(Request $request)
    {
        $request->validate([
            'student_ids'   => 'required|array',
            'student_ids.*' => 'integer|exists:students,id',
            'export_type'   => 'required|in:single,separate',
        ]);

        $studentIds = $request->input('student_ids', []);
        $exportType = $request->input('export_type', 'single');

        $activeCount = DB::table('students')
            ->whereIn('id', $studentIds)
            ->where('status', 'active')
            ->count();

        if ($activeCount === 0) {
            return response()->json(['error' => true, 'message' => 'No active students found']);
        }

        if ($exportType === 'single') {
            $export = new StudentsCredentialsExport($studentIds);
            $fileName = 'students-credentials-all-classes.xlsx';
            return Excel::download($export, $fileName);
        } else {
            return $this->generateClassFolderStructure($studentIds);
        }
    }

    private function generateClassFolderStructure($studentIds)
    {
        $classesWithSections = DB::table('students')
            ->leftJoin('class', 'students.class_id', '=', 'class.id')
            ->leftJoin('custom_classes', 'students.custom_class_id', '=', 'custom_classes.id')
            ->whereIn('students.id', $studentIds)
            ->where('students.status', 'active')
            ->select(
                DB::raw("CASE 
                    WHEN custom_classes.nomenclature IS NOT NULL AND custom_classes.nomenclature <> '' 
                    THEN custom_classes.nomenclature 
                    ELSE class.name 
                END AS class_name"),
                'custom_classes.section'
            )
            ->distinct()
            ->orderBy('class_name')
            ->orderBy('custom_classes.section')
            ->get();

        if ($classesWithSections->isEmpty()) {
            return response()->json(['error' => true, 'message' => 'No class-section data found']);
        }

        $classGroups = [];
        foreach ($classesWithSections as $item) {
            $className = $item->class_name;
            if (!isset($classGroups[$className])) {
                $classGroups[$className] = [];
            }
            $classGroups[$className][] = $item->section;
        }

        $zipFileName = 'students-credentials-class-wise.zip';
        $zipPath = storage_path('app/temp/' . $zipFileName);
        
        if (!file_exists(dirname($zipPath))) {
            mkdir(dirname($zipPath), 0755, true);
        }

        $zip = new ZipArchive();
        
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
            foreach ($classGroups as $className => $sections) {
                $cleanClassName = $this->cleanFileName($className);
                
                foreach ($sections as $section) {
                    // Create export for each class-section
                    $export = new StudentsCredentialsExport(
                        $studentIds, 
                        $className, 
                        $section
                    );
                    
                    $cleanSection = $this->cleanFileName($section);
                    $fileName = "Section {$cleanSection}.xlsx";
                    $folderPath = "{$cleanClassName}/";
                    
                    // Store Excel file temporarily
                    $tempFileName = "temp_{$cleanClassName}_{$cleanSection}.xlsx";
                    Excel::store($export, 'temp/' . $tempFileName);
                    $tempExcelPath = storage_path('app/temp/' . $tempFileName);
                    
                    // Add to zip with folder structure
                    if (file_exists($tempExcelPath)) {
                        $zip->addFile($tempExcelPath, $folderPath . $fileName);
                    }
                }
            }
            
            $zip->close();
            
            // Clean up temporary Excel files
            foreach ($classGroups as $className => $sections) {
                $cleanClassName = $this->cleanFileName($className);
                foreach ($sections as $section) {
                    $cleanSection = $this->cleanFileName($section);
                    $tempFileName = "temp_{$cleanClassName}_{$cleanSection}.xlsx";
                    $tempExcelPath = storage_path('app/temp/' . $tempFileName);
                    
                    if (file_exists($tempExcelPath)) {
                        unlink($tempExcelPath);
                    }
                }
            }
            
            // Return zip file as download
            return response()->download($zipPath)->deleteFileAfterSend(true);
        }
        
        return response()->json(['error' => true, 'message' => 'Failed to create zip file'], 500);
    }

    private function cleanFileName($name)
    {
        // Clean filename - remove special characters and replace with underscores
        return preg_replace('/[^a-zA-Z0-9\-]/', '-', $name);
    }

    // Method to get class-section summary for frontend display
    public function getClassSectionSummary(Request $request)
    {
        $request->validate([
            'student_ids' => 'required|array',
            'student_ids.*' => 'integer|exists:students,id'
        ]);

        $studentIds = $request->input('student_ids');

        $classSummary = DB::table('students')
            ->leftJoin('class', 'students.class_id', '=', 'class.id')
            ->leftJoin('custom_classes', 'students.custom_class_id', '=', 'custom_classes.id')
            ->whereIn('students.id', $studentIds)
            ->where('students.status', 'active')
            ->select(
                DB::raw("CASE 
                    WHEN custom_classes.nomenclature IS NOT NULL AND custom_classes.nomenclature <> '' 
                    THEN custom_classes.nomenclature 
                    ELSE class.name 
                END AS class_name"),
                'custom_classes.section',
                DB::raw('COUNT(students.id) as student_count')
            )
            ->groupBy('class_name', 'custom_classes.section')
            ->orderBy('class_name')
            ->orderBy('custom_classes.section')
            ->get();

        // Group by class for summary
        $groupedSummary = [];
        foreach ($classSummary as $item) {
            $className = $item->class_name;
            if (!isset($groupedSummary[$className])) {
                $groupedSummary[$className] = [
                    'class_name' => $className,
                    'sections' => [],
                    'total_students' => 0
                ];
            }
            $groupedSummary[$className]['sections'][] = [
                'section' => $item->section,
                'student_count' => $item->student_count
            ];
            $groupedSummary[$className]['total_students'] += $item->student_count;
        }

        return response()->json([
            'class_summary' => array_values($groupedSummary),
            'total_selected' => count($studentIds)
        ]);
    }


	
	/**
	 * Date : 23-10-2025
	 * Function: Create School's users.
	 * */
	public function viewSchoolAdmin() {

		$title = 'Delegate Portal Access';

		$user = Auth::user();
		$DashboardModule = DashboardModule::select('role_id','name','slug','route_name','icon','order_no','status')
		->whereIn('role_id', [0, $user->role_id])
		->where('status',1)->orderBy('order_no')->get();

        $school_id = DB::table('school_reference')->where('school_user_id', $user->id)->where('status', 1)->value('school_id');

		$schoolUsers = DB::table('school_reference as sref')
			->join('users as u', 'u.id', '=', 'sref.school_user_id')
			->join('usermetas as um', 'um.user_id', '=', 'u.id')
			->leftJoin('dashboard_modules as m', function ($join) {
				$join->whereRaw("JSON_CONTAINS(um.module_access, JSON_QUOTE(m.route_name))");
			})
			->where('sref.school_id', $school_id)
			->where('u.role_id', 8)
			->select(
				'u.id',
				'u.self_registrationId',
				'u.userid',
				'u.name',
				'u.email',
				'u.phone',
				'u.position',
				'um.gender',
				'um.dob',
				'um.qualification',
				DB::raw("GROUP_CONCAT(DISTINCT m.name ORDER BY m.order_no ASC SEPARATOR ', ') as module_names"),
				DB::raw("CASE WHEN sref.status = 1 THEN 'Active' ELSE 'Inactive' END as status")
			)
			->groupBy(
				'u.id','u.self_registrationId','u.userid','u.name','u.email',
				'u.phone','um.gender','um.dob','um.qualification','u.position','sref.status'
			)
			->get();

	   	// echo "<pre>"; print_r($schoolUsers);exit();

	
		$state_list  = State::orderBy('name', 'asc')->get();   
        $cities = District::orderBy('name', 'asc')->get(['id', 'name']);
		$SchoolDetails = DB::table('schools')->select('school_name','logo','school_code')->where('id', $school_id)->first();


		return view('school.admin.view-school-admin', compact('title','state_list','cities','DashboardModule','schoolUsers','SchoolDetails'));
	}

	private function generateUserId() {
	    $prefix = 'GFFSU';
	    $lastUser = User::orderBy('id', 'desc')->first();

	    if ($lastUser && $lastUser->userid) {
	        preg_match('/\d+$/', $lastUser->userid, $matches);
	        $number = isset($matches[0]) ? (int)$matches[0] + 1 : 1;
	    } else {
	        $number = 1;
	    }
	    $userid = $prefix . str_pad($number, 7, '0', STR_PAD_LEFT);
	    return $userid;
	}

	public function storeSchoolAdmin(Request $request) {

        $request->validate([
            'trainerName' => 'required|string|max:255',
            'gender' => 'required|string',
            'qualification' => 'required|string|max:255',
            'email' => 'required|email:dns|unique:users,email',
            'mobile' => 'required|digits:10|unique:users,phone',
            'designation' => 'required|string',
            'dob' => 'required|date',
            'module_access' => 'required|array|min:1',
            'module_access.*' => 'string'
        ]);

        DB::beginTransaction();

        try {

			$dob = $request->post('dob');
			$password = str_replace('-', '', $dob).'@f365';

	        $user = User::create([
	            'name' => $request->trainerName,
	            'email' => $request->email,
	            'phone' => $request->mobile,                
	            'position' => $request->designation,
	            'userid' => $request->email,
	            'self_registrationId' => $this->generateUserId(),
	            'password' => Hash::make($password), 
	            'role_id' => 8,   
	            'status' => 1, 
	            'created_at' => now(),
	            'updated_at' => now(),
	        ]);

	        $creatorId = Auth::id();
	        $schoolId = DB::table('school_reference')->where('school_user_id', $creatorId)->where('status', 1)->value('school_id');
	        if (!$schoolId) {
	            throw new \Exception("Creator is not linked to any school in school_reference.");
	        }

	        DB::table('school_reference')->insert([
	            'school_id' => $schoolId,
	            'school_user_id' => $user->id,
	            'status' => 1,
	            'created_at' => now(),
	            'updated_at' => now(),
	        ]);

	        UserMeta::updateOrCreate(
	            ['user_id' => $user->id],
	            [
	                'gender' => $request->gender,
	                'dob' => $request->dob,
	                'qualification' => $request->qualification,
	                'address' => $request->address,
	                'module_access' => json_encode($request->module_access),
	                'created_by' => $creatorId,
	                'created_at' => now(),
	                'updated_at' => now(),
	            ]
	        );

	        DB::commit();

			if ($request->ajax()) {
				return response()->json(['status' => 'success', 'message' => 'School Admin added and linked to school successfully!']);
			}
			return redirect()->back()->with('success', 'School Admin added and linked to school successfully!');

        } catch (\Throwable $e) {
	       DB::rollBack();

			if ($request->ajax()) {
				return response()->json(['status' => 'error', 'message' => 'Failed to add School Admin: ' . $e->getMessage()], 500);
			}
			return redirect()->back()->with('error', 'Failed to add School Admin: ' . $e->getMessage());
	    }
    }

    public function handleAdminAction(Request $request) {
	    $request->validate([
	        'users_id' => 'required|integer|exists:users,id',
	        'action' => 'required|string|in:activate,deactivate,delete'
	    ]);

	    $users = User::find($request->users_id);

	    if(!$users) {
	        return response()->json(['success' => false, 'message' => 'School Admin not found']);
	    }

	    switch($request->action) {
	        case 'activate':
	            DB::table('school_reference')->where('school_user_id', $request->users_id)->update(
	            	[  'status' => 1 , 'updated_at' => now()]
			    );
	            $message = 'School Admin activated successfully';
	            break;

	        case 'deactivate':
	            DB::table('school_reference')->where('school_user_id', $request->users_id)->update(
	            	[ 'status' => 0, 'updated_at' => now()]
			    );
	            $message = 'School Admin deactivated successfully';
	            break;

	        case 'delete':

	            DB::table('usermetas')->where('user_id', $request->users_id)->delete();
                DB::table('school_reference')->where('school_user_id', $request->users_id)->delete();

                $users->delete();

	            $message = 'School Admin deleted successfully';
	            break;

	        default:
	            return response()->json(['success' => false, 'message' => 'Invalid action']);
	    }

	    return response()->json(['success' => true, 'message' => $message]);
	}

	public function exportAdminCredentials(Request $request) {

	    $schoolUserIds = $request->input('school_user_ids', []);
	    if(empty($schoolUserIds)) {

	        return response()->json(['message' => 'No School Admin selected'], 400);
	    }

	    $timestamp = Carbon::now()->format('Ymd_His');
		$fileName = "school-admins_{$timestamp}.xlsx";
		return Excel::download(new SchoolAdminCredentials($schoolUserIds), $fileName);

	}

	public function updateAdminDetails(Request $request){

		$userId = $request->viewerId;

		$request->validate([
			'trainerName'    => 'required|string|max:255',
			'gender'         => 'required|string',
			'qualification'  => 'required|string|max:255',
			'email'          => 'required|email|unique:users,email,' . $userId,			
            'mobile' 		 => 'required|digits:10|unique:users,phone,' . $userId,
			'designation'    => 'required|string',
			'dob'            => 'required|date',
			'module_access'  => 'required|array|min:1',
			'module_access.*'=> 'string'
		]);

		$dob = $request->dob;
		$password = str_replace('-', '', $dob).'@f365';

		DB::table('users')
			->where('id', $userId)
			->update([
				'name'       => $request->trainerName,
				'email'      => $request->email,
				'phone'      => $request->mobile,
				'position'   => $request->designation,
				'password' 	 => Hash::make($password),
				'updated_at' => now(),
			]);

		DB::table('usermetas')
			->where('user_id', $userId)
			->update([
				'gender'        => $request->gender,
				'qualification' => $request->qualification,
				'dob'           => $request->dob,
				'module_access' => json_encode($request->module_access),
				'updated_at'    => now(),
			]);

		// Return JSON response instead of redirect
		return response()->json([
			'status' => 'success',
			'message' => 'Viewer details updated successfully!',
		]);
	}


	public function StudentsSportsMapping(Request $request, DataTableListService $dataTable) {

	    $title = 'Students Sports Mapping';
	    $creatorId = Auth::id();
	    $schoolId = DB::table('school_reference')->where('school_user_id', $creatorId)->where('status', 1) ->value('school_id');
	    $school = School::find($schoolId);

		$year = date('Y');
		$month = date('m');
		$academicYear = ($month >= 4)
			? $year . '-' . ($year + 1)
			: ($year - 1) . '-' . $year;
		
	    if ($request->ajax()) {

	        $query = DB::table('students as s')
	            ->leftJoin('class as c', 's.class_id', '=', 'c.id')

	            ->leftJoin('custom_classes', 's.custom_class_id', '=', 'custom_classes.id')

	            ->leftJoin('student_map_sports as sms', function ($join) use ($schoolId) {
	                $join->on('s.id', '=', 'sms.student_id')
	                    ->where('sms.school_id', '=', $schoolId);
	            })
	            ->leftJoin('sports as sp', 'sms.sports_id', '=', 'sp.id')
	            ->leftJoin('users as u', 'sms.submitted_by', '=', 'u.id')
	            ->where('s.school_code', '=', $school->school_code)
				->where('s.academic_year', $academicYear)
	            ->select(
	                's.id as student_id',
	                's.student_name as student_name',
	                's.class_id',
	                'c.name as class',
	                's.section_id',
					'custom_classes.orders as class_order',
	                's.rollno',					
					'sms.sports_id',
	                DB::raw("CASE WHEN sp.name IS NULL THEN '---' ELSE sp.name END as sport_name"),
	                DB::raw("CASE WHEN u.name IS NULL THEN '---' ELSE u.name END as submitted_by"),
	                DB::raw("CASE WHEN sms.created_at IS NULL THEN '---' ELSE DATE_FORMAT(sms.created_at, '%d-%m-%Y') END as mapped_on"),
	                DB::raw("CASE 
							WHEN custom_classes.nomenclature IS NOT NULL AND custom_classes.nomenclature <> '' 
							THEN custom_classes.nomenclature 
							ELSE c.name 
						 END AS display_classname"),
					'custom_classes.section'

	            )
	            ->orderByRaw('CASE WHEN sp.id IS NULL THEN 1 ELSE 0 END')
	            ->orderBy('s.class_id')
	            ->orderBy('s.section_id')
	            ->orderBy('s.student_name');

            if ($request->filled('class')) {
	            $classFilter = $request->input('class');
	            list($class_id, $section_id) = array_pad(explode('-', $classFilter), 2, null);

	            if (!empty($class_id)) {
	                $query->where('s.class_id', $class_id);
	            }

	            if (!empty($section_id)) {
	                $query->where('s.section_id', $section_id);
	            }
	        }
			if ($request->filled('sports')) {
	            $sportsId = $request->input('sports');

	            if (!empty($sportsId)) {
	                $query->where('sms.sports_id', $sportsId);
	            }
	        }

	     
	        $filters = [
	            'class_id' => function ($query, $value) {
	                list($class_id, $section_id) = array_pad(explode('-', $value), 2, null);

	                if (!empty($class_id)) {
	                    $query->where('s.class_id', $class_id);
	                }

	                if (!empty($section_id)) {
	                    $query->where('s.section_id', $section_id);
	                }
	            },
	        ];
			
			$search = $request->input('search.value');
			if ($search) {
				$query->where(function ($q) use ($search) {
					$q->where('s.student_name', 'LIKE', "%{$search}%")
					->orWhere('s.section_id', 'LIKE', "%{$search}%")
					->orWhere('sp.name', 'LIKE', "%{$search}%")
					->orWhere('u.name', 'LIKE', "%{$search}%");
				});
			}

	        return $dataTable
            ->setQuery($query)
            ->setSortableColumns([
			    'student_name' => 's.student_name',
			    'class' => 'class_order',
			    'section_id' => 's.section_id',
			    'sport_name' => 'sp.name',
			    'submitted_by' => 'u.name',
			    'mapped_on' => 'sms.created_at'
			])
            ->setFilters($filters)
            ->render($request);
	    }

	    return view('school.modules.students-sports-mapping', compact('title'));
	}


    public function ExportStudentsSportsMapping(Request $request) {
	    
	    $ids = $request->input('student_ids');

	    if (empty($ids)) {
	        return response()->json(['error' => 'No IDs provided'], 400);
	    }
	    $creatorId = Auth::id();
    	$schoolId = DB::table('school_reference')->where('school_user_id', $creatorId)->where('status', 1)->value('school_id');    	
    	$school = DB::table('schools')->select('school_name')->where('id', $schoolId)->first();

    	$schoolName = $school->school_name ?? 'Unknown School';

	    $fileName = 'student_sports_mapping_' . now()->format('Y_m_d_H_i_s') . '.xlsx';

	    return Excel::download(new \App\Exports\StudentSportsMappingExport($ids, $schoolId, $schoolName), $fileName);
	}


	// date: 10-11-2025 login as student method 

	public function loginAsStudent(Request $request){

		$student = Sstudent::where('id', $request->student_id)
			->where('status', 'active')
			->first();

		if (!$student) {
			return response()->json([
				'success' => false,
				'message' => 'Student has been transferred.'
			]);
		}

		$class = DB::table('custom_classes')
			->join('class', 'class.id', '=', 'custom_classes.class_id')
			->join('students', 'students.custom_class_id', '=', 'custom_classes.id')
			->select(
				'custom_classes.id',
				'custom_classes.class_id',
				'custom_classes.section',
				DB::raw("CASE 
					WHEN custom_classes.nomenclature IS NOT NULL 
						AND custom_classes.nomenclature <> '' 
					THEN custom_classes.nomenclature 
					ELSE class.name 
				END AS classname")
			)
			->where('students.id', $request->student_id)
			->first();

		$request->session()->regenerate();

		session([
			'Auth_id' => Auth::guard('web')->id(),
			'Role_id' => Auth::user()->role_id == '4' ? 'School' : 'Guest',
			'impersonate_guard' => 'web',
			'student_id' => $request->student_id,
			'student_name' => $student->student_name,
			'clsss' => $class->classname,
			'section' => $student->section_id,
			'rollno' => $student->rollno,
		]);


		Auth::guard('sstudent')->login($student);

		$cookie = cookie(
			'my_cookie_dot',
			$this->generateRandomString(),
			60,
			'/',
			config('app.cookie_domain'),
			true,
			true,
			false,
			'None'
		);

		return response()->json([
			'success' => true,
			'redirect_url' => route('student.dashboard')
		])->cookie($cookie);
	}


	public function leaveStudent(Request $request){
		$schoolId = session('Auth_id');
		$guard = session('impersonate_guard');

		if (!$schoolId || !$guard) {
			return response()->json(['success' => false, 'message' => 'No impersonation session found']);
		}

		Auth::guard('sstudent')->logout();

		$user = Auth::guard($guard)->loginUsingId($schoolId);

		session()->forget(['Auth_id', 'Role_id','impersonate_guard', 'student_id', 'student_name', 'clsss', 'section', 'rollno','term_id']);
		$request->session()->regenerate();
		$cookie = cookie(
			'my_cookie_dot',
			$this->generateRandomString(),
			60,
			'/',
			config('app.cookie_domain'),
			true,
			true,
			false,
			'None'
		);
		
		if($user->role_id == '4'){
			return response()->json([
				'success' => true,
				'redirect_url' => route('managestudent')
			])->cookie($cookie);
		}else{
			return response()->json([
				'success' => true,
				'redirect_url' => route('guest.home')
			])->cookie($cookie);
		}
	}

}
