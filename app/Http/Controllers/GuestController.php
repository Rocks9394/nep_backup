<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\TrainerSchoolMappingRequested;
use Auth;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class GuestController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:web');
    }

    public function home(): View
    {
        $user = Auth::guard('web')->user();

        abort_unless($user && in_array((int) $user->role_id, [10, 3], true), 403);

        $title = 'Home';
        $today = Carbon::today();
        $startDate = $today->copy()->subDays(6);

        $savedGoals = DB::table('user_fitness_goals')
            ->where('user_id', $user->id)
            ->first();

        $goals = (object) [
            'steps_goal' => (int) ($savedGoals->steps_goal ?? 8000),
            'water_goal_ml' => (int) ($savedGoals->water_goal_ml ?? 2500),
            'calories_goal' => (int) ($savedGoals->calories_goal ?? 400),
            'active_minutes_goal' => (int) ($savedGoals->active_minutes_goal ?? 45)
        ];

        $logs = DB::table('user_fitness_daily_logs')
            ->where('user_id', $user->id)
            ->whereBetween('log_date', [$startDate->toDateString(), $today->toDateString()])
            ->get()
            ->keyBy(fn ($item) => Carbon::parse($item->log_date)->toDateString());

        $weeklyLogs = collect();

        for ($i = 0; $i < 7; $i++) {
            $date = $startDate->copy()->addDays($i);
            $dateKey = $date->toDateString();
            $log = $logs->get($dateKey);

            $weeklyLogs->push((object) [
                'date' => $dateKey,
                'day' => $date->format('l'),
                'short_day' => $date->format('D'),
                'steps' => (int) ($log->steps ?? 0),
                'water_intake_ml' => (int) ($log->water_intake_ml ?? 0),
                'calories_burned' => (int) ($log->calories_burned ?? 0),
                'active_minutes' => (int) ($log->active_minutes ?? 0)
            ]);
        }

        $weeklyTotals = [
            'steps' => $weeklyLogs->sum('steps'),
            'water' => $weeklyLogs->sum('water_intake_ml'),
            'calories' => $weeklyLogs->sum('calories_burned'),
            'active_minutes' => $weeklyLogs->sum('active_minutes')
        ];

        $weeklyAverages = [
            'steps' => round($weeklyTotals['steps'] / 7),
            'water' => round($weeklyTotals['water'] / 7),
            'calories' => round($weeklyTotals['calories'] / 7),
            'active_minutes' => round($weeklyTotals['active_minutes'] / 7)
        ];

        $todayLog = $weeklyLogs->firstWhere('date', $today->toDateString());

        $goalProgress = [
            'steps' => $goals->steps_goal > 0 ? min(100, round(($todayLog->steps / $goals->steps_goal) * 100)) : 0,
            'water' => $goals->water_goal_ml > 0 ? min(100, round(($todayLog->water_intake_ml / $goals->water_goal_ml) * 100)) : 0,
            'calories' => $goals->calories_goal > 0 ? min(100, round(($todayLog->calories_burned / $goals->calories_goal) * 100)) : 0,
            'active_minutes' => $goals->active_minutes_goal > 0 ? min(100, round(($todayLog->active_minutes / $goals->active_minutes_goal) * 100)) : 0
        ];

        $weekLabel = $startDate->format('d M') . ' - ' . $today->format('d M Y');

        return view('fill-darts.guest-home', compact(
            'title',
            'weeklyLogs',
            'weeklyTotals',
            'weeklyAverages',
            'goals',
            'todayLog',
            'goalProgress',
            'weekLabel'
        ));
    }
    public function storeManualHealthData(Request $request){
       
        $user = Auth::guard('web')->user();

        abort_unless($user && in_array((int) $user->role_id, [10, 3], true), 403);

        $validated = $request->validate([
            'log_date' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:' . now()->subDays(6)->toDateString()],
            'steps' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'water_intake_ml' => ['nullable', 'integer', 'min:0', 'max:20000'],
            'calories_burned' => ['nullable', 'integer', 'min:0', 'max:20000'],
            'active_minutes' => ['nullable', 'integer', 'min:0', 'max:1440']
        ]);

        $metrics = [
            'steps' => $validated['steps'] ?? null,
            'water_intake_ml' => $validated['water_intake_ml'] ?? null,
            'calories_burned' => $validated['calories_burned'] ?? null,
            'active_minutes' => $validated['active_minutes'] ?? null
        ];

        $hasValue = collect($metrics)->contains(fn ($value) => $value !== null && $value > 0);

        if (!$hasValue) {
            return response()->json([
                'success' => false,
                'message' => 'Please enter at least one health metric.'
            ], 422);
        }

        DB::transaction(function () use ($user, $validated, $metrics) {
            $date = $validated['log_date'];

            DB::table('user_fitness_daily_logs')->insertOrIgnore([
                'user_id' => $user->id,
                'log_date' => $date,
                'steps' => 0,
                'water_intake_ml' => 0,
                'calories_burned' => 0,
                'active_minutes' => 0,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            $dailyLog = DB::table('user_fitness_daily_logs')
                ->where('user_id', $user->id)
                ->where('log_date', $date)
                ->lockForUpdate()
                ->first();

            $activityMetrics = [
                'steps' => 'steps',
                'water_intake_ml' => 'water',
                'calories_burned' => 'calories',
                'active_minutes' => 'active_minutes'
            ];

            foreach ($metrics as $column => $value) {
                if ($value === null || $value <= 0) {
                    continue;
                }

                DB::table('user_fitness_daily_logs')
                    ->where('id', $dailyLog->id)
                    ->increment($column, $value, ['updated_at' => now()]);

                DB::table('user_fitness_activity_logs')->insert([
                    'user_id' => $user->id,
                    'log_date' => $date,
                    'metric_type' => $activityMetrics[$column],
                    'value' => $value,
                    'update_type' => 'increment',
                    'source' => 'manual',
                    'device_name' => null,
                    'external_event_id' => null,
                    'recorded_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Health data saved successfully.'
        ]);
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
        abort_unless($user && in_array((int) $user->role_id, [10, 3], true), 403);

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
        abort_unless($user && in_array((int) $user->role_id, [10, 3], true), 403);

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
        abort_unless($user && in_array((int) $user->role_id, [10, 3], true), 403);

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

        $schoolUserIds = DB::table('school_reference')
            ->where('school_id', $validated['school_id'])
            ->where('status', 1)
            ->pluck('school_user_id');
        $schoolUsers = User::query()->whereIn('id', $schoolUserIds)->get();

        if ($schoolUsers->isEmpty()) {
            return response()->json([
                'message' => 'This school does not have an active school account to receive mapping requests.',
            ], 422);
        }

        DB::transaction(function () use ($schoolUsers, $user, $validated): void {
            DB::table('school_trainers')->insert([
                'trainer_id' => $user->id,
                'school_id' => $validated['school_id'],
                'status' => 0,
                'created_at' => now(),
                'updated_at' => now(),
                'mapped_on' => now(),
            ]);

            foreach ($schoolUsers as $schoolUser) {
                $schoolUser->notify(new TrainerSchoolMappingRequested(
                    (int) $user->id,
                    (string) $user->name,
                    (int) $validated['school_id'],
                ));
            }
        });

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
