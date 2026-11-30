<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TermMaster;
use App\Traits\ReportHelperTrait;
use Carbon\Carbon;
use DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Session;

class Fitness365Controller extends Controller
{
    use ReportHelperTrait;

    public function stateData()
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer '.env('CISCE_Bearer_TOKEN'),
            ])->get('https://active.cisce.org/api/states-data');

            return $response->json();
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function stateWiseFitnessData()
    {
        try {
            $response = Http::withOptions([
                'verify' => false,
            ])->withHeaders([
                'Authorization' => 'Bearer '.env('CISCE_Bearer_TOKEN'),
            ])->get('https://active.cisce.org/api/states-fitness-data');

            return $response->json();
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function nationalFitnessData(Request $request)
    {
        $validated = $request->validate([
            'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'skill' => ['nullable', 'string', 'max:255'],
        ]);

        $query = DB::table('SeniorTestResults as str')
            ->join('skill_reports as sr', 'sr.id', '=', 'str.TestTypeID')
            ->join('students', 'students.id', '=', 'str.StudentID')
            ->join('term_masters as tm', 'tm.id', '=', 'str.TermId')
            ->where('tm.academic_year', $validated['academic_year'])
            ->whereIn('str.TestTypeID', [16, 17, 19, 20, 21, 22, 23])
            ->whereNotNull('str.level')
            ->whereNotIn('str.level', ['', 'N.A.'])
            ->whereRaw("str.level REGEXP '^L[1-7]$'");

        if (! empty($validated['skill'])) {
            $query->where('sr.skill_name', $validated['skill']);
        }

        $countsByLevel = array_fill_keys(['L1', 'L2', 'L3', 'L4', 'L5', 'L6', 'L7'], 0);
        $results = $query
            ->select('str.level', DB::raw('COUNT(str.StudentID) as total'))
            ->groupBy('str.level')
            ->get();

        foreach ($results as $result) {
            $countsByLevel[$result->level] = (int) $result->total;
        }

        $totalResults = array_sum($countsByLevel);
        $levels = [];
        foreach ($countsByLevel as $level => $count) {
            $levels[$level] = [
                'count' => $count,
                'percentage' => $totalResults
                    ? round(($count / $totalResults) * 100, 1)
                    : 0,
            ];
        }

        return response()->json([
            'academic_year' => $validated['academic_year'],
            'skill' => $validated['skill'] ?? null,
            'total_results' => $totalResults,
            'levels' => $levels,
        ]);
    }

    public function cwsnFitnessAnalytics(Request $request): JsonResponse
    {
        $testColumns = $this->cwsnFitnessTestColumns();
        $validated = $request->validate([
            'term_id' => ['required', 'integer'],
            'test_id' => ['required', Rule::in([...array_keys($testColumns), 'all'])],
        ]);

        $schoolId = $this->dashboardSchoolId();
        abort_unless($schoolId, 403, 'No active school is available for this account.');

        $selectedTerm = TermMaster::where('school_id', $schoolId)
            ->where('id', $validated['term_id'])
            ->first();
        abort_unless($selectedTerm, 404, 'The selected term is not available for this school.');

        $termIds = $this->getCurrentAndPreviousTermIds($schoolId, (int) $selectedTerm->id);
        $currentTermId = (int) ($termIds[0] ?? $selectedTerm->id);
        $previousTermId = isset($termIds[1]) ? (int) $termIds[1] : null;
        $selectedTestId = (string) $validated['test_id'];
        $nationalSummary = $this->summarizeCwsnFitnessAcrossTests(
            $selectedTerm->academic_year,
            $testColumns
        );
        $categories = ['NI', 'AFZ', 'HFZ'];

        if ($selectedTestId === 'all') {
            $testName = 'All Tests (Combined)';
            $currentSummary = $this->summarizeCwsnFitnessAcrossTests(
                null,
                $testColumns,
                $schoolId,
                [$currentTermId]
            );
            $previousSummary = $this->summarizeCwsnFitnessAcrossTests(
                null,
                $testColumns,
                $schoolId,
                $previousTermId ? [$previousTermId] : []
            );
        } else {
            $testId = (int) $selectedTestId;
            $testColumn = $testColumns[$testId];
            $test = DB::table('skill_reports as sr')
                ->join('TestTypeMaster as ttm', 'ttm.TestTypeID', '=', 'sr.TestTypeMasterID')
                ->where('sr.id', $testId)
                ->select('sr.skill_name', 'ttm.TestTypeID as benchmark_test_type_id')
                ->first();
            abort_unless($test, 422, 'The selected CWSN test is not configured.');

            $benchmarks = DB::table('cwsn_fitness_benchmarks')
                ->where('test_type_id', $test->benchmark_test_type_id)
                ->get()
                ->keyBy(fn (object $benchmark) => $benchmark->age.'|'.strtolower($benchmark->gender));
            abort_if($benchmarks->isEmpty(), 422, 'No CWSN benchmarks are configured for this test.');

            $schoolRows = $this->getCwsnFitnessRows($testColumn, $schoolId, $termIds, null);
            $testName = $test->skill_name;
            $currentRows = $schoolRows->filter(
                fn (object $row) => (int) $row->term_id === $currentTermId
            );
            $previousRows = $previousTermId
                ? $schoolRows->filter(fn (object $row) => (int) $row->term_id === $previousTermId)
                : collect();
            $currentSummary = $this->summarizeCwsnFitnessRows($currentRows, $benchmarks, $testId);
            $previousSummary = $this->summarizeCwsnFitnessRows($previousRows, $benchmarks, $testId);
        }

        return response()->json([
            'test_id' => $selectedTestId === 'all' ? 'all' : (int) $selectedTestId,
            'test_name' => $testName,
            'academic_year' => $selectedTerm->academic_year,
            'categories' => $categories,
            'current' => [
                'term_id' => $currentTermId,
                ...$currentSummary,
            ],
            'previous' => [
                'term_id' => $previousTermId,
                ...$previousSummary,
            ],
            'national' => $nationalSummary,
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function cwsnFitnessTestColumns(): array
    {
        return [
            29 => '20m_pacer',
            30 => '15m_pacer',
            32 => '1mile_run_walk',
            35 => 'shoulder_stretch',
            36 => 'sit_and_reach',
            37 => 'modified_apley_test',
            43 => 'curlup',
            44 => 'modified_curlup',
            45 => 'dumbbell_press',
            46 => 'pullup',
            47 => 'pushup',
            48 => 'seated_pushup',
            49 => 'trunk_lift',
            55 => 'Isometric_pushup',
            56 => 'reverse_curl',
            57 => 'modified_pullup',
            58 => '40m_push_walk',
        ];
    }

    private function dashboardSchoolId(): ?int
    {
        $user = auth()->user();
        if ((int) $user->role_id === 3) {
            $selectedSchoolId = Session::get('SelectSchoolId');
            $query = DB::table('school_trainers')
                ->where('trainer_id', $user->id)
                ->where('status', 1);

            if ($selectedSchoolId) {
                $query->where('school_id', $selectedSchoolId);
            }

            $schoolId = $query->value('school_id');
        } else {
            $schoolId = DB::table('school_reference')
                ->where('school_user_id', $user->id)
                ->where('status', 1)
                ->value('school_id');
        }

        return $schoolId ? (int) $schoolId : null;
    }

    private function getCwsnFitnessRows(
        string $scoreColumn,
        ?int $schoolId,
        array $termIds,
        ?string $academicYear
    ): Collection {
        $query = DB::table('CwsnTestResultSummary as r')
            ->join('students as s', 's.id', '=', 'r.student_id')
            ->join('term_masters as tm', 'tm.id', '=', 'r.term_id')
            ->where('s.is_pwd', '1')
            ->whereIn('s.class_id', [5, 6, 7, 8, 9, 10, 11, 12])
            ->whereNotIn('s.status', ['transfer', 'deactivated'])
            ->whereNotNull("r.$scoreColumn")
            ->select('r.term_id', 's.dob', 's.gender', "r.$scoreColumn as score");

        if ($schoolId !== null) {
            $query->where('s.school_id', $schoolId);
        }

        if ($termIds !== []) {
            $query->whereIn('r.term_id', $termIds);
        }

        if ($academicYear !== null) {
            $query->where('tm.academic_year', $academicYear);
        }

        return $query->get();
    }

    /**
     * @return array{
     *     total_results: int,
     *     categories: array<string, array{count: int, percentage: int|float}>
     * }
     */
    private function summarizeCwsnFitnessRows(
        Collection $rows,
        Collection $benchmarks,
        int $testId
    ): array {
        $categories = array_fill_keys(['NI', 'AFZ', 'HFZ'], 0);
        $totalResults = 0;

        foreach ($rows as $row) {
            if (! $row->dob || ! is_numeric($row->score)) {
                continue;
            }

            $score = (float) $row->score;
            if ($testId === 32 && in_array($score, [1000.0, 1001.0, 1002.0], true)) {
                continue;
            }

            $gender = match (strtolower(trim((string) $row->gender))) {
                'male' => 'boys',
                'female' => 'girls',
                default => null,
            };
            if ($gender === null) {
                continue;
            }

            $age = Carbon::parse($row->dob)->age;
            $benchmark = $benchmarks->get($age.'|'.$gender);
            if (! $benchmark) {
                continue;
            }

            $outcome = $this->classifyCwsnFitnessOutcome($score, $benchmark);
            $categories[$outcome]++;
            $totalResults++;
        }

        $distribution = [];
        foreach ($categories as $category => $count) {
            $distribution[$category] = [
                'count' => $count,
                'percentage' => $totalResults
                    ? round(($count / $totalResults) * 100, 1)
                    : 0,
            ];
        }

        return [
            'total_results' => $totalResults,
            'categories' => $distribution,
        ];
    }

    private function summarizeCwsnFitnessAcrossTests(
        ?string $academicYear,
        array $testColumns,
        ?int $schoolId = null,
        ?array $termIds = null
    ): array {
        $testTypes = DB::table('skill_reports as sr')
            ->join('TestTypeMaster as ttm', 'ttm.TestTypeID', '=', 'sr.TestTypeMasterID')
            ->whereIn('sr.id', array_keys($testColumns))
            ->select('sr.id', 'ttm.TestTypeID as test_type_id')
            ->get();

        $benchmarksByType = DB::table('cwsn_fitness_benchmarks')
            ->whereIn('test_type_id', $testTypes->pluck('test_type_id')->unique())
            ->get()
            ->groupBy('test_type_id')
            ->map(fn (Collection $benchmarks) => $benchmarks->keyBy(
                fn (object $benchmark) => $benchmark->age.'|'.strtolower($benchmark->gender)
            ));

        $availableTestColumns = [];
        $benchmarksByTest = [];
        foreach ($testTypes as $testType) {
            $testId = (int) $testType->id;
            $benchmarks = $benchmarksByType->get($testType->test_type_id);
            if (! $benchmarks || ! isset($testColumns[$testId])) {
                continue;
            }

            $availableTestColumns[$testId] = $testColumns[$testId];
            $benchmarksByTest[$testId] = $benchmarks;
        }

        abort_if($availableTestColumns === [], 422, 'No benchmark-supported CWSN fitness tests are configured.');

        $query = DB::table('CwsnTestResultSummary as r')
            ->join('students as s', 's.id', '=', 'r.student_id')
            ->join('term_masters as tm', 'tm.id', '=', 'r.term_id')
            ->where('s.is_pwd', '1')
            ->whereIn('s.class_id', [5, 6, 7, 8, 9, 10, 11, 12])
            ->whereNotIn('s.status', ['transfer', 'deactivated'])
            ->select('s.dob', 's.gender');

        if ($academicYear !== null) {
            $query->where('tm.academic_year', $academicYear);
        }

        if ($schoolId !== null) {
            $query->where('s.school_id', $schoolId);
        }

        if ($termIds !== null) {
            $query->whereIn('r.term_id', $termIds);
        }

        foreach ($availableTestColumns as $testId => $scoreColumn) {
            $query->addSelect("r.$scoreColumn as cwsn_test_$testId");
        }

        $query->where(function ($scoreQuery) use ($availableTestColumns) {
            foreach ($availableTestColumns as $scoreColumn) {
                $scoreQuery->orWhereNotNull("r.$scoreColumn");
            }
        });

        $categories = array_fill_keys(['NI', 'AFZ', 'HFZ'], 0);
        $totalResults = 0;
        foreach ($query->get() as $row) {
            if (! $row->dob) {
                continue;
            }

            $gender = match (strtolower(trim((string) $row->gender))) {
                'male' => 'boys',
                'female' => 'girls',
                default => null,
            };
            if ($gender === null) {
                continue;
            }

            $age = Carbon::parse($row->dob)->age;
            foreach ($availableTestColumns as $testId => $scoreColumn) {
                $score = $row->{"cwsn_test_$testId"};
                if (! is_numeric($score)) {
                    continue;
                }

                $score = (float) $score;
                if ($testId === 32 && in_array($score, [1000.0, 1001.0, 1002.0], true)) {
                    continue;
                }

                $benchmark = $benchmarksByTest[$testId]->get($age.'|'.$gender);
                if (! $benchmark) {
                    continue;
                }

                $outcome = $this->classifyCwsnFitnessOutcome($score, $benchmark);
                $categories[$outcome]++;
                $totalResults++;
            }
        }

        $distribution = [];
        foreach ($categories as $category => $count) {
            $distribution[$category] = [
                'count' => $count,
                'percentage' => $totalResults
                    ? round(($count / $totalResults) * 100, 1)
                    : 0,
            ];
        }

        return [
            'total_results' => $totalResults,
            'categories' => $distribution,
        ];
    }
}
