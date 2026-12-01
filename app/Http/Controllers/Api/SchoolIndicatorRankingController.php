<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SchoolIndicatorRankingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;

class SchoolIndicatorRankingController extends Controller
{
    public function __invoke(Request $request, SchoolIndicatorRankingService $rankingService): JsonResponse
    {
        $testColumns = [
            29, 30, 32, 35, 36, 37, 43, 44, 45, 46, 47, 48, 49, 55, 56, 57, 58,
        ];
        $validated = $request->validate([
            'term_id' => ['required', 'integer'],
            'skill' => ['nullable', 'string', 'max:255'],
            'cwsn_test_id' => ['required', Rule::in([...$testColumns, 'all'])],
        ]);

        $user = $request->user();
        if ((int) $user->role_id === 3) {
            $schoolQuery = DB::table('school_trainers')
                ->where('trainer_id', $user->id)
                ->where('status', 1);
            $selectedSchoolId = Session::get('SelectSchoolId');

            if ($selectedSchoolId) {
                $schoolQuery->where('school_id', $selectedSchoolId);
            }

            $schoolId = $schoolQuery->value('school_id');
        } else {
            $schoolId = DB::table('school_reference')
                ->where('school_user_id', $user->id)
                ->where('status', 1)
                ->value('school_id');
        }

        abort_unless($schoolId, 403, 'No active school is available for this account.');

        $term = DB::table('term_masters')
            ->where('school_id', $schoolId)
            ->where('id', $validated['term_id'])
            ->where('is_deleted', 0)
            ->first();
        abort_unless($term, 404, 'The selected term is not available for this school.');

        return response()->json([
            'term_id' => (int) $term->id,
            'rankings' => $rankingService->rankings(
                (int) $schoolId,
                (int) $term->id,
                $validated['skill'] ?? null,
                (string) $validated['cwsn_test_id']
            ),
        ]);
    }
}
