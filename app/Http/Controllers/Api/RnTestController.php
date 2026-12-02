<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RnTestController extends Controller
{
    // GET /api/rn-test/students
    public function students(Request $request) {

        $request->validate([
            'search' => 'nullable|string|max:100',
            'status' => 'nullable|in:pending,completed',
            'page' => 'nullable|integer|min:1',
        ]);

        $query = DB::table('students as s')
            ->select(
                's.id',
                's.student_name',
                's.school_id',
                's.school_code',
                's.student_uid',
                's.class_id',
                's.section_id'
            )
            ->selectRaw("
                CASE WHEN EXISTS (
                    SELECT 1
                    FROM rn_test_assessments a
                    WHERE a.student_id = s.id
                )
                THEN 'completed'
                ELSE 'pending'
                END AS assessment_status
            ")
            ->where('s.status', 'active');

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('s.student_name', 'like', "%{$search}%")
                  ->orWhere('s.student_uid', 'like', "%{$search}%")
                  ->orWhere('s.school_code', 'like', "%{$search}%");
            });
        }

        if ($request->status === 'pending') {
            $query->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('rn_test_assessments as a')
                    ->whereColumn('a.student_id', 's.id');
            });
        } elseif ($request->status === 'completed') {
            $query->whereExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('rn_test_assessments as a')
                    ->whereColumn('a.student_id', 's.id');
            });
        }

        return response()->json(
            $query->orderBy('s.student_name')->paginate(20)
        );
    }

    // GET /api/rn-test/students/{id}
    public function student($id) {
        $student = DB::table('students')
            ->where('id', $id)
            ->where('status', 'active')
            ->first([
                'id',
                'student_name',
                'school_id',
                'school_code',
                'student_uid',
                'class_id',
                'section_id',
            ]);

        if (!$student) {
            return response()->json([
                'message' => 'Student not found.',
            ], 404);
        }

        return response()->json(['data' => $student]);
    }

    // POST /api/rn-test/assessments
    public function storeAssessment(Request $request) {

        $validator = Validator::make($request->all(), [
            'student_id' => 'required|integer|exists:students,id',
            'height' => 'required|numeric|min:30|max:250',
            'weight' => 'required|numeric|min:1|max:300',
            'score' => 'required|numeric|min:0|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $student = DB::table('students')
            ->where('id', $request->student_id)
            ->where('status', 'active')
            ->first([
                'id',
                'school_id',
                'school_code',
                'student_uid',
            ]);

        if (!$student) {
            return response()->json([
                'message' => 'Active student not found.',
            ], 404);
        }

        $id = DB::table('rn_test_assessments')->insertGetId([
            'student_id' => $student->id,
            'school_id' => $student->school_id,
            'school_code' => $student->school_code,
            'student_uid' => $student->student_uid,
            'height' => $request->height,
            'weight' => $request->weight,
            'Score' => $request->score,
            'status' => 'completed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $assessment = DB::table('rn_test_assessments')
            ->where('id', $id)
            ->first();

        return response()->json([
            'message' => 'Assessment submitted successfully.',
            'data' => $assessment,
        ], 201);
    }

    // GET /api/rn-test/assessments
    public function assessments(Request $request) {

        $request->validate([
            'student_id' => 'nullable|integer',
            'page' => 'nullable|integer|min:1',
        ]);

        $query = DB::table('rn_test_assessments as a')
            ->join('students as s', 's.id', '=', 'a.student_id')
            ->select('a.*', 's.student_name');

        if ($request->filled('student_id')) {
            $query->where('a.student_id', $request->student_id);
        }

        return response()->json(
            $query->orderByDesc('a.created_at')->paginate(20)
        );
    }
}
