<?php

namespace App\Http\Controllers;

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

        return view('guest.home', compact('title', 'guestStudents'));
    }

    public function guestStudentMapping(Request $request): JsonResponse
    {
        $user = Auth::guard('web')->user();
        abort_unless((int) $user->role_id === 10, 403);

        $validated = $request->validate([
            'school_id' => ['bail', 'required', 'integer', 'exists:schools,id'],
            'student_id' => ['bail', 'required', 'integer', 'exists:students,id'],
        ]);

        $studentBelongsToSchool = DB::table('students')
            ->where('id', $validated['student_id'])
            ->where('school_id', $validated['school_id'])
            ->exists();

        abort_unless($studentBelongsToSchool, 404, 'Student not found in the selected school.');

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
}
