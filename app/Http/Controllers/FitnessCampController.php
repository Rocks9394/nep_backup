<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use DB;
use Auth;
use App\Models\Sstudent;
use Illuminate\Support\Str;


class FitnessCampController extends Controller
{


    
    public function index(Request $request){

        $title = 'Fitness Camp';
        if (!Auth::check()) {
            Auth::logout();
            return redirect()->route('login');
        }
        $userId = Auth::id();

        $schoolId = DB::table('school_reference')
            ->where('school_user_id', $userId)
            ->where('status', 1)
            ->value('school_id');

        if ($request->ajax()) {

            $start = (int) $request->input('start', 0);
            $length = (int) $request->input('length', 100);

            $baseQuery = DB::table('school_fitness_camp_mappings as sc')
                ->join('fitness_camps as fc', 'fc.id', '=', 'sc.camp_id')
                ->where('sc.school_id', $schoolId)
                ->select(
                    'fc.id',
                    'fc.camp_name',
                    'fc.venue',
                    'fc.start_date',
                    'fc.end_date',
                    'fc.coordinator_name',
                    'fc.phone',
                    'fc.email_id',
                    'fc.registration_token',
                    'fc.description'
                )
                ->distinct();

            $query = clone $baseQuery;

            // Registered students count for each camp.
            $query->addSelect(DB::raw('(
                SELECT COUNT(*)
                FROM student_fitness_camp_mappings AS sfcm
                WHERE sfcm.camp_id = fc.id
            ) AS registered_students'));
             
            // Search
            if ($request->filled('search.value')) {
                $search = $request->input('search.value');

                $query->where(function ($q) use ($search) {
                    $q->where('fc.camp_name', 'like', "%{$search}%")
                        ->orWhere('fc.venue', 'like', "%{$search}%")
                        ->orWhere('fc.coordinator_name', 'like', "%{$search}%")
                        ->orWhere('fc.phone', 'like', "%{$search}%")
                        ->orWhere('fc.email_id', 'like', "%{$search}%");
                });
            }

            // Ordering
            $orderIndex = (int) $request->input('order.0.column', 0);
            $orderDir = strtolower($request->input('order.0.dir', 'desc'));

            $sortable = [
                1 => 'fc.camp_name',
                2 => 'fc.venue',
                3 => 'fc.start_date',
                4 => 'fc.end_date',
                5 => 'fc.coordinator_name',
                6 => 'fc.phone',
                7 => 'fc.email_id',
                8 => 'fc.description',
            ];

            if (isset($sortable[$orderIndex]) && in_array($orderDir, ['asc', 'desc'], true)) {
                $query->orderBy($sortable[$orderIndex], $orderDir);
            } else {
                $query->orderBy('fc.id', 'desc');
            }

            $recordsTotal = (clone $baseQuery)->count();

            $recordsFiltered = (clone $query)
                ->reorder()
                ->count();

            if ($length !== -1) {
                $query->skip($start)->take($length);
            }

            $data = $query->get();

            return response()->json([
                'draw' => (int) $request->input('draw'),
                'recordsTotal' => $recordsTotal,
                'recordsFiltered' => $recordsFiltered,
                'data' => $data,
            ]);
        }

        $region = DB::table('regions')
            ->where('status', 1)
            ->orderBy('name')
            ->get();

        $zones = DB::table('zones')
            ->orderBy('name')
            ->get();

        return view('school.camp', compact('title', 'region', 'zones'));
    }


    // camp registration 
    public function campRegistration(Request $request){

        $validated = $request->validate([
            'camp_name'        => 'required|string|max:255',
            'camp_venue'       => 'required|string|max:255',
            'start_date'       => 'required|date',
            'end_date'         => 'required|date|after_or_equal:start_date',
            'coordinator_name' => 'required|string|max:255',
            'mobile_number'    => 'required|digits:10',
            'email'            => 'required|email|max:255',
            'description'      => 'nullable|string',
        ]);

        try {
            $userId = Auth::id();

            $schoolId = DB::table('school_reference')
                ->where('school_user_id', $userId)
                ->where('status', 1)
                ->value('school_id');

            if (!$schoolId) {
                return response()->json([
                    'success' => false,
                    'message' => 'School not found for the logged-in user.',
                ], 403);
            }

            $campId = DB::table('fitness_camps')->insertGetId([
                'camp_name'        => $validated['camp_name'],
                'venue'            => $validated['camp_venue'],
                'start_date'       => $validated['start_date'],
                'end_date'         => \Carbon\Carbon::parse($validated['end_date'])->endOfDay(),
                'coordinator_name' => $validated['coordinator_name'],
                'phone'            => $validated['mobile_number'],
                'email_id'          => $validated['email'],
                'description'      => $validated['description'] ?? null,
                'registration_token' => (string) Str::uuid(),
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);

            DB::table('school_fitness_camp_mappings')->insert([
                'school_id'     => $schoolId,
                'camp_id'       => $campId
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Camp registered successfully.',
                'camp_id' => $campId,
            ]);

        } catch (\Exception $e) {
            \Log::error('Fitness camp registration failed: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Unable to register camp. Please try again.',
            ], 500);
        }
    }

    // student registration form for camp
    public function studentRegistration($token){

        $camp = DB::table('fitness_camps as fc')
            ->where('fc.registration_token', $token)
            ->select(
                'fc.id',
                'fc.camp_name',
                'fc.venue',
                'fc.start_date',
                'fc.end_date',
                'fc.coordinator_name',
                'fc.phone',
                'fc.email_id',
                'fc.description'
            )
            ->first();

        abort_if(!$camp, 404, 'Camp registration link is invalid.');

        // Fetch PWD Details
        $pwdDetails = DB::table('pwd_categories')
		->join('pwd_types', 'pwd_types.pwd_cat_id', '=', 'pwd_categories.id')->get();

		$anthropometricData = DB::table('anthropometric_table')->orderBy('id')->get()->groupBy('anthropometric_type');
		

        $title = "Student Registration";

        return view('school.student-camp-registration', compact(
            'title',
            'camp',
            'pwdDetails',
            'anthropometricData'
        ));
    }

    // search school 
    public function searchSchools(Request $request){
        $search = trim($request->input('search', ''));

        if (strlen($search) < 2) {
            return response()->json([
                'status' => true,
                'schools' => []
            ]);
        }

        $schools = DB::table('schools')
            ->select('id', 'school_name', 'school_code', 'state','district', 'city')
            // ->where('status', 1)
            ->where(function ($query) use ($search) {
                $query->where('school_name', 'LIKE', '%' . $search . '%')
                    ->orWhere('school_code', 'LIKE', '%' . $search . '%');
            })
            ->orderBy('school_name')
            ->limit(15)
            ->get();

        return response()->json([
            'status' => true,
            'schools' => $schools
        ]);
    }

    public function searchCampStudents(Request $request){
        $schoolId = $request->input('school_id');
        $search = trim($request->input('search', ''));

        if (!$schoolId || strlen($search) < 2) {
            return response()->json(['status' => true, 'students' => []]);
        }

        $students = DB::table('students as s')
            ->join('custom_classes as cc', 'cc.id', '=', 's.custom_class_id')
            ->join('class as c', 'c.id', '=', 'cc.class_id')
            ->where('s.school_id', $schoolId)
            ->where(function ($query) use ($search) {
                $query->where('s.student_name', 'LIKE', '%' . $search . '%')
                    ->orWhere('s.student_uid', 'LIKE', '%' . $search . '%')
                    ->orWhere('s.email_id', 'LIKE', '%' . $search . '%');
            })
            ->select(
                's.id',
                's.student_name',
                's.student_uid',
                's.email_id',
                's.gender',
                's.dob',
                's.rollno',
                DB::raw("CASE WHEN cc.nomenclature IS NOT NULL AND cc.nomenclature <> '' THEN cc.nomenclature ELSE c.name END AS class_name"),
                'cc.section'
            )
            ->orderBy('s.student_name')
            ->limit(15)
            ->get();

        return response()->json(['status' => true, 'students' => $students]);
    }

    public function getCampStudent($studentId){
        $student = DB::table('students as s')
            ->join('schools as sc', 'sc.id', '=', 's.school_id')
            ->join('custom_classes as cc', 'cc.id', '=', 's.custom_class_id')
            ->join('class as c', 'c.id', '=', 'cc.class_id')
            ->where('s.id', $studentId)
            ->select(
                's.id',
                's.student_name',
                's.student_uid',
                's.email_id',
                's.gender',
                's.dob',
                's.rollno',
                'sc.school_name',
                DB::raw("CASE WHEN cc.nomenclature IS NOT NULL AND cc.nomenclature <> '' THEN cc.nomenclature ELSE c.name END AS class_name"),
                'cc.section'
            )
            ->first();

        abort_if(!$student, 404, 'Student not found.');

        return response()->json(['status' => true, 'student' => $student]);
    }

    public function registerCampStudent(Request $request){
        $rules = [
            'camp_id' => 'required|integer|exists:fitness_camps,id',
            'school_id' => 'required|integer|exists:schools,id',
            'selected_student_id' => 'nullable|integer|exists:students,id',
		];

		if (!$request->filled('selected_student_id')) {
		    $rules += [
		        'student_name' => 'required|string|max:100|regex:/^[a-zA-Z][a-zA-Z\s.]*$/u',
		        'student_uid' => [
		            'required',
		            function ($attribute, $value, $fail) use ($request) {
		                $existingStudent = Sstudent::where('student_uid', $value)
		                    ->where('school_id', $request->input('school_id'))
		                    ->where('academic_year', '2026-2027')
		                    ->first();

		                if ($existingStudent) {
		                    $fail('The registration number is already assigned to: ' . ucfirst($existingStudent->student_name));
		                }
		            },
		        ],
		        'email' => 'required|email|max:255',
		        'gender' => 'required|in:Male,Female',
		        'dob' => 'required|date',
		        'section' => 'required|not_in:0',
		        'class' => 'required|not_in:0',
		        'rollno' => [
		            'required',
		            'alpha_num',
		            'digits_between:1,4',
		            function ($attribute, $value, $fail) use ($request) {
		                $exists = Sstudent::where('class_id', $request->input('class'))
		                    ->where('school_id', $request->input('school_id'))
		                    ->where('academic_year', '2026-2027')
		                    ->where('section_id', $request->input('section'))
		                    ->where('rollno', $value)
		                    ->value('student_name');

		                if ($exists) {
		                    $fail('The roll number is already assigned to: ' . $exists);
		                }
		            },
		        ],
		        'is_pwd_add' => 'required|in:0,1',
		        'pwdTypesForAdd' => [
		            function ($attribute, $value, $fail) use ($request) {
		                if ($request->input('is_pwd_add') == 1 && empty($value)) {
		                    $fail('Please select at least one disability type.');
		                }
		            },
		        ],
		    ];
		}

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
		    'rollno.alpha_num'      => 'Roll Number can only contain letters and numbers.',
		    'rollno.digits_between' => 'Roll number should be between 1 and 4 digits',

		    'studentuid.required'   => 'Please provide student user id',
		    'studentuid.min'        => 'Student user id must be at least 8 characters',
		];


	    $validator = Validator::make($request->all(), $rules, $customMessages);

	    if ($validator->fails()) {
	        return response()->json([
                'status' => false,
                'errors' => $validator->errors(),
            ], 422);
	    }

        $validated = $validator->validated();

        $words = explode(" ", $request->post('student_name'));
        $namefirstletter = $words[0];
        $password = strtolower($namefirstletter) . '@' . $request->post('student_uid');

        $year = date('Y');
        $month = date('m');

        $academicYear = ($month >= 4)
            ? $year . '-' . ($year + 1)
            : ($year - 1) . '-' . $year;

        $studentId = $validated['selected_student_id'] ?? null;

        if (!$studentId) {
            if ((int) $validated['is_pwd_add'] === 1 && empty($validated['pwdTypesForAdd'])) {
                return response()->json([
                    'status' => false,
                    'message' => 'Please select at least one disability type.',
                ], 422);
            }

            $customClass = DB::table('custom_classes')
                ->where('school_id', $validated['school_id'])
                ->where('id', $validated['class'])
                ->first();

            if (!$customClass) {
                return response()->json([
                    'status' => false,
                    'message' => 'The selected class and section are not available in this school.',
                ], 422);
            }

            $studentId = DB::table('students')->insertGetId([
                'school_id' => $validated['school_id'],
                'school_code' => DB::table('schools')->where('id', $validated['school_id'])->value('school_code'),
                'student_uid' => $validated['student_uid'] ?? null,
                'student_name' => $validated['student_name'],
                'gender' => $validated['gender'],
                'dob' => $validated['dob'],
                'email_id' => $validated['email'] ?? null,
                'class_id' => $customClass->class_id,
                'custom_class_id' => $customClass->id,
                'section_id' => $validated['section'] ?? null,
                'rollno' => $validated['rollno'] ?? null,
                'status' => 'active',
                'academic_year' => $academicYear,
                'user_id'       => $request->post('studentuid'),
                'password'      => Hash::make($password),
                'password_generated' => 1,
                'is_pwd' => $validated['is_pwd_add'],
            ]);

            $pwdType = null;
            if (!empty($validated['pwdTypesForAdd'][0])) {
                [, $pwdType] = array_pad(explode('|', $validated['pwdTypesForAdd'][0], 2), 2, null);
            }

            DB::table('students_meta')->insert([
                'student_id' => $studentId,
                'is_pwd' => $validated['is_pwd_add'],
                'disability_types' => !empty($validated['pwdTypesForAdd'])
                    ? json_encode($validated['pwdTypesForAdd'])
                    : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($pwdType) {
                DB::table('student_rpwd_mapping')->insert([
                    'student_id' => $studentId,
                    'pwd_type_id' => $pwdType,
                ]);
            }
        }

        $studentBelongsToSchool = DB::table('students')
            ->where('id', $studentId)
            ->where('school_id', $validated['school_id'])
            ->exists();
            
        if (!$studentBelongsToSchool) {
            return response()->json([
                'status' => false,
                'message' => 'The selected student does not belong to this school.',
            ], 422);
        }

        $alreadyRegistered = DB::table('student_fitness_camp_mappings')
            ->where('camp_id', $validated['camp_id'])
            ->where('student_id', $studentId)
            ->exists();

        if ($alreadyRegistered) {
            return response()->json([
                'status' => false,
                'message' => 'This student is already registered for the camp.',
            ], 422);
        }

        DB::table('student_fitness_camp_mappings')->insert([
            'camp_id' => $validated['camp_id'],
            'student_id' => $studentId,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Student registered successfully.',
        ]);
    }

    public function addSchool(Request $request){
        $validated = $request->validate([
            'school_name' => 'required|string|max:255',
            'school_code' => 'required|string|max:50|unique:schools,school_code',
            'school_principal' => 'nullable|string|max:255',
            'school_email' => 'nullable|email|max:255',
            'region' => 'nullable|string|max:255',
            'zonename' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:255',
            'district' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
        ]);

        $schoolId = DB::table('schools')->insertGetId([
            'school_name' => $validated['school_name'],
            'school_code' => $validated['school_code'],
            'school_principal' => $validated['school_principal'] ?? null,
            'school_email' => $validated['school_email'] ?? null,
            'region' => $validated['region'] ?? null,
            'zonename' => $validated['zonename'] ?? null,
            'state' => $validated['state'] ?? null,
            'district' => $validated['district'] ?? null,
            'address' => $validated['address'] ?? null,
            'status' => 1,
            'added_date' => now(),
        ]);

        $school = DB::table('schools')
            ->select('id', 'school_name', 'school_code')
            ->where('id', $schoolId)
            ->first();

        return response()->json([
            'status' => true,
            'message' => 'School added successfully.',
            'school' => $school
        ]);
    }
    public function getSchoolClasses($schoolId){

        $classes = DB::table('class')
            ->join('custom_classes', 'custom_classes.class_id', '=','class.id')
            ->where('custom_classes.school_id', $schoolId)
            ->where('class.status', 1)
            ->select(
                'class.id',
                'custom_classes.id as custom_class_id',
                'custom_classes.section',
                DB::raw("
                    CASE
                        WHEN custom_classes.nomenclature IS NOT NULL AND custom_classes.nomenclature <> ''
                        THEN custom_classes.nomenclature
                        ELSE class.name
                    END AS classname
                ")
            )
            ->groupBy('class.id','custom_classes.id','custom_classes.section','class.name')
            ->orderBy('class.orders')
            ->orderBy('custom_classes.section')
            ->get();

        return response()->json([
            'status' => true,
            'classes' => $classes
        ]);
    }

    public function getSchoolSections($schoolId, $customClassId)
    {
        $sections = DB::table('custom_classes')
            ->where('school_id', $schoolId)
            ->where('id', $customClassId)
            ->pluck('section');

        return response()->json([
            'status' => true,
            'sections' => $sections,
        ]);
    }

}