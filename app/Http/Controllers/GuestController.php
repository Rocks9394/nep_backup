<?php

namespace App\Http\Controllers;

use App\Models\User;
use Auth;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GuestController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:web');
    }

    public function home(): View
    {
        $user = Auth::guard('web')->user();
        abort_unless((int) $user->role_id === 10, 403);

        $title = 'Home';

        return view('fill-darts.guest-home', compact('title'));
    }
    public function membersDetails(Request $request){

        $user = Auth::guard('web')->user();

        $title = 'Members Details';
        $guestStudents = DB::table('guest_student_mapping as gsm')
            ->join('students as s', 's.id', '=', 'gsm.student_id')
            ->join('schools', 'schools.id', '=', 's.school_id')
            ->leftJoin('custom_classes as cc', 'cc.id', '=', 's.custom_class_id')
            ->leftJoin('class as c', 'c.id', '=', 'cc.class_id')
            ->where('gsm.guest_id', $user->id)
            ->select(
                's.id',
                's.student_name',
                'schools.school_code',
                'schools.school_name',
                's.rollno',
                'cc.section',
                DB::raw("CASE WHEN cc.nomenclature IS NOT NULL AND cc.nomenclature <> '' THEN cc.nomenclature ELSE c.name END AS class_name")
            )
            ->orderBy('s.student_name')
            ->get();
            
        // echo"<pre>";print_r($guestStudents);exit();

        return view('fill-darts.members-details', compact('title', 'guestStudents'));

    }



    public function guestStudentMapping(Request $request): JsonResponse
    {
        $user = Auth::guard('web')->user();
        abort_unless((int) $user->role_id === 10, 403);

        $validated = $request->validate([
            'student_id' => ['bail', 'required', 'integer', 'exists:students,id'],
            'user_id' => ['bail', 'required', 'string', 'max:100'],
            'dob' => ['bail', 'required', 'date_format:Y-m-d'],
        ]);

        $studentMatchesCredentials = DB::table('students')
            ->where('id', $validated['student_id'])
            ->where('user_id', $validated['user_id'])
            ->where('dob', $validated['dob'])
            ->exists();

        abort_unless($studentMatchesCredentials, 404, 'Student not found with these details.');

        $alreadyMapped = DB::table('guest_student_mapping')
            ->where('guest_id', $user->id)
            ->where('student_id', $validated['student_id'])
            ->exists();

        if (! $alreadyMapped) {
            DB::table('guest_student_mapping')->insert([
                'guest_id' => $user->id,
                'student_id' => $validated['student_id'],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => $alreadyMapped ? 'Student is already added.' : 'Student added successfully.',
        ]);
    }

    public function removeGuestStudentMapping(int $studentId): JsonResponse
    {
        $user = Auth::guard('web')->user();
        abort_unless((int) $user->role_id === 10, 403);

        $removed = DB::table('guest_student_mapping')
            ->where('guest_id', $user->id)
            ->where('student_id', $studentId)
            ->delete();

        abort_unless($removed > 0, 404, 'Child mapping not found.');

        return response()->json([
            'success' => true,
            'message' => 'Child removed successfully.',
        ]);
    }

    public function searchStudent(Request $request): JsonResponse
    {
        $user = Auth::guard('web')->user();
        abort_unless((int) $user->role_id === 10, 403);

        $validated = $request->validate([
            'user_id' => ['bail', 'required', 'string', 'max:100'],
            'dob' => ['bail', 'required', 'date_format:Y-m-d'],
        ]);

        $student = DB::table('students as s')
            ->join('schools', 'schools.id', '=', 's.school_id')
            ->leftJoin('custom_classes as cc', 'cc.id', '=', 's.custom_class_id')
            ->leftJoin('class as c', 'c.id', '=', 'cc.class_id')
            ->where('s.user_id', $validated['user_id'])
            ->where('s.dob', $validated['dob'])
            ->select(
                's.id',
                's.student_name',
                'schools.school_name',
                'schools.school_code',
                's.rollno',
                'cc.section',
                DB::raw("CASE WHEN cc.nomenclature IS NOT NULL AND cc.nomenclature <> '' THEN cc.nomenclature ELSE c.name END AS class_name")
            )
            ->orderByDesc('s.id')
            ->first();

        if (! $student) {
            return response()->json(['message' => 'No student found with these details.'], 404);
        }

        return response()->json(['student' => $student]);
    }

    public function checkTrainerData(): JsonResponse
    {
        $user = Auth::guard('web')->user();
        abort_unless($user instanceof User && (int) $user->role_id === 3, 403);

        $missingFields = $this->missingTrainerProfileFields($user);

        if ($missingFields !== []) {
            return response()->json([
                'message' => 'Please complete your Profile to request school mapping.',
                'profile_url' => route('editprofile'),
            ], 422);
        }

        return response()->json(['success' => true]);
    }

    public function requestTrainerSchoolMapping(Request $request): JsonResponse
    {
        $user = Auth::guard('web')->user();
        abort_unless($user instanceof User && (int) $user->role_id === 3, 403);

        $missingFields = $this->missingTrainerProfileFields($user);

        if ($missingFields !== []) {
            return response()->json([
                'message' => 'Please complete your Profile to request school mapping.',
                'profile_url' => route('editprofile'),
            ], 422);
        }

        $validated = $request->validate([
            'school_id' => ['bail', 'required', 'integer', 'exists:schools,id'],
        ]);

        $existingMapping = DB::table('school_trainers')
            ->where('trainer_id', $user->id)
            ->where('school_id', $validated['school_id'])
            ->first();

        if ($existingMapping) {
            $message = (int) $existingMapping->status === 1
                ? 'You are already mapped to this school.'
                : 'Your request to this school has already been submitted.';

            return response()->json(['message' => $message], 409);
        }

        DB::table('school_trainers')->insert([
            'trainer_id' => $user->id,
            'school_id' => $validated['school_id'],
            'status' => 0,
            'created_at' => now(),
            'updated_at' => now(),
            'mapped_on' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Your school mapping request has been submitted successfully.',
        ]);
    }

    public function trainerSchoolMappingRequests(): JsonResponse
    {
        $user = Auth::guard('web')->user();
        abort_unless($user instanceof User && (int) $user->role_id === 3, 403);

        $requests = DB::table('school_trainers as st')
            ->join('schools as s', 's.id', '=', 'st.school_id')
            ->where('st.trainer_id', $user->id)
            ->orderByDesc('st.created_at')
            ->get([
                's.school_name',
                'st.status',
                'st.created_at as requested_at',
            ])
            ->map(static fn (object $request): array => [
                'school_name' => $request->school_name,
                'status' => (int) $request->status === 1 ? 'Mapped' : 'Pending',
                'requested_at' => $request->requested_at,
            ]);

        return response()->json(['requests' => $requests]);
    }

    private function missingTrainerProfileFields(User $user): array
    {
        $userMeta = DB::table('usermetas')
            ->where('user_id', $user->id)
            ->first();

        $requiredFields = [
            'Trainer name' => $user->name,
            'Email' => $user->email,
            'Phone' => $user->phone,
            'Gender' => $userMeta?->gender,
            'Date of birth' => $userMeta?->dob,
            'Qualification' => $userMeta?->qualification,
            'Region' => $userMeta?->region_id,
            'State' => $userMeta?->state_id,
            'District' => $userMeta?->district,
            'City' => $userMeta?->city,
        ];

        $missingFields = [];

        foreach ($requiredFields as $label => $value) {
            if (blank($value)) {
                $missingFields[] = $label;
            }
        }

        if (! preg_match('/^\d{6}$/', (string) ($userMeta?->pincode ?? ''))) {
            $missingFields[] = 'PIN code';
        }

        return $missingFields;
    }
}
