<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Rankings\SchoolIndicatorTotals;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * This site's per-school ranking totals for an academic year, for the other site's ranking build.
 *
 * The API is off (404) until services.rankings.api_token is set, and every caller must send that token.
 */
class SchoolIndicatorTotalsController extends Controller
{
    /**
     * Serves this site's saved totals (school_indicator_totals of this site's source), 1,000 schools per page at most.
     * On CISCE this is what GoForFit's CisceSchoolIndicatorTotalsApi reads during rankings:build.
     *
     * Checks: 404 when RANKINGS_API_TOKEN is empty; 401 when the bearer token is wrong;
     * 404 when no totals were saved for the year (run rankings:snapshot first). Limited to 60 calls a minute.
     *
     * Example: GET /api/school-indicator-totals?academic_year=2026-2027&page=1&per_page=1000
     *   → {"academic_year": "2026-2027", "source": "cisce", "generated_at": "...",
     *      "data": [{"school_code": "400123", "region": "...", "zone": "...",
     *                "health": {"positive": 70, "total": 200}, "fitness": {...}, "cwsn_fitness": {...}}, ...],
     *      "meta": {"page": 1, "per_page": 1000, "last_page": 2, "total_schools": 1850}}
     */
    public function __invoke(Request $request): JsonResponse
    {
        $apiToken = (string) config('services.rankings.api_token');
        abort_if($apiToken === '', 404);
        abort_unless(hash_equals($apiToken, (string) $request->bearerToken()), 401, 'A valid bearer token is required.');

        $validated = $request->validate([
            'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:1000'],
        ]);
        $source = (string) config('services.rankings.source');
        $totalsQuery = DB::table('school_indicator_totals')
            ->where('academic_year', $validated['academic_year'])
            ->where('source', $source);
        $generatedAt = (clone $totalsQuery)->max('generated_at');
        abort_if($generatedAt === null, 404, 'No totals have been saved for this academic year.');

        $page = $totalsQuery
            ->orderBy('school_code')
            ->paginate((int) ($validated['per_page'] ?? 1000), ['*'], 'page', (int) ($validated['page'] ?? 1));

        return response()->json([
            'academic_year' => $validated['academic_year'],
            'source' => $source,
            'generated_at' => now()->parse($generatedAt)->toIso8601String(),
            'data' => collect($page->items())->map(function (object $row): array {
                $school = [
                    'school_code' => $row->school_code,
                    'school_name' => $row->school_name,
                    'state' => $row->state,
                    'district' => $row->district,
                    'region' => $row->region,
                    'zone' => $row->zone,
                ];

                foreach (SchoolIndicatorTotals::INDICATORS as $indicator) {
                    $school[$indicator] = [
                        'positive' => (int) $row->{$indicator.'_positive'},
                        'total' => (int) $row->{$indicator.'_total'},
                    ];
                }

                return $school;
            })->all(),
            'meta' => [
                'page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'last_page' => $page->lastPage(),
                'total_schools' => $page->total(),
            ],
        ]);
    }
}
