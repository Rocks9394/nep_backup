<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ReportHelperTrait;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CwsnNationalFitnessController extends Controller
{
    use ReportHelperTrait;

    public function __invoke(Request $request): JsonResponse
    {

        $testColumns = $this->cwsnFitnessTestColumns();
        $validated = $request->validate([
            'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'test_id' => ['required', Rule::in([...array_keys($testColumns), 'all'])],
        ]);

        $termIds = DB::table('term_masters')
            ->where('academic_year', $validated['academic_year'])
            ->where('is_deleted', 0)
            ->pluck('id')
            ->map(fn (mixed $termId): int => (int) $termId)
            ->all();
        abort_if($termIds === [], 404, 'No terms are available for the selected academic year.');

        $selectedTestId = (string) $validated['test_id'];
        $selectedTestColumns = $selectedTestId === 'all'
            ? $testColumns
            : [(int) $selectedTestId => $testColumns[(int) $selectedTestId]];

        [$availableTestColumns, $benchmarksByTest] = $this->benchmarkSupportedTests($selectedTestColumns);
        abort_if($availableTestColumns === [], 422, 'No benchmark-supported CWSN fitness tests are configured.');

        $summary = $this->summarizeNationalFitness(
            $availableTestColumns,
            $benchmarksByTest,
            $termIds,
            $selectedTestId === '32'
        );

        return response()->json([
            'test_id' => $selectedTestId === 'all' ? 'all' : (int) $selectedTestId,
            'national' => $summary,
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

    /**
     * @param  array<int, string>  $testColumns
     * @return array{array<int, string>, array<int, Collection>}
     */
    private function benchmarkSupportedTests(array $testColumns): array
    {
        $testTypes = DB::table('skill_reports as sr')
            ->join('TestTypeMaster as ttm', 'ttm.TestTypeID', '=', 'sr.TestTypeMasterID')
            ->whereIn('sr.id', array_keys($testColumns))
            ->select('sr.id', 'ttm.TestTypeID as test_type_id')
            ->get();

        $benchmarksByType = DB::table('cwsn_fitness_benchmarks')
            ->whereIn('test_type_id', $testTypes->pluck('test_type_id')->unique())
            ->get()
            ->groupBy('test_type_id')
            ->map(fn (Collection $benchmarks): Collection => $benchmarks->keyBy(
                fn (object $benchmark): string => $benchmark->age.'|'.strtolower($benchmark->gender)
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

        return [$availableTestColumns, $benchmarksByTest];
    }

    /**
     * @param  array<int, string>  $testColumns
     * @param  array<int, Collection>  $benchmarksByTest
     * @param  array<int, int>  $termIds
     * @return array{total_results: int, categories: array<string, array{count: int, percentage: float|int}>}
     */
    private function summarizeNationalFitness(
        array $testColumns,
        array $benchmarksByTest,
        array $termIds,
        bool $includeNotCalculatedOneMileResults
    ): array {
        $query = DB::table('CwsnTestResultSummary as r')
            ->join('students as s', 's.id', '=', 'r.student_id')
            ->whereIn('r.term_id', $termIds)
            ->where('s.is_pwd', '1')
            ->whereIn('s.class_id', [5, 6, 7, 8, 9, 10, 11, 12])
            ->whereNotIn('s.status', ['transfer', 'deactivated'])
            ->select('s.dob', 's.gender');

        foreach ($testColumns as $testId => $scoreColumn) {
            $query->addSelect("r.$scoreColumn as cwsn_test_$testId");
        }

        $query->where(function ($scoreQuery) use ($testColumns): void {
            foreach ($testColumns as $scoreColumn) {
                $scoreQuery->orWhereNotNull("r.$scoreColumn");
            }
        });

        $categories = ['NI' => 0, 'AFZ' => 0, 'HFZ' => 0];
        $totalResults = 0;

        foreach ($query->get() as $row) {
            $gender = match (strtolower(trim((string) $row->gender))) {
                'male' => 'boys',
                'female' => 'girls',
                default => null,
            };

            foreach ($testColumns as $testId => $scoreColumn) {
                $score = $row->{"cwsn_test_$testId"};

                if (! is_numeric($score)) {
                    continue;
                }

                $score = (float) $score;
                if ($testId === 32 && in_array($score, [1000.0, 1001.0, 1002.0], true)) {
                    if ($includeNotCalculatedOneMileResults) {
                        $categories['Not Calculated'] = ($categories['Not Calculated'] ?? 0) + 1;
                        $totalResults++;
                    }

                    continue;
                }

                if (! $row->dob || $gender === null) {
                    continue;
                }

                $age = Carbon::parse($row->dob)->age;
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
            if ($category === 'Not Calculated' && $count === 0) {
                continue;
            }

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
