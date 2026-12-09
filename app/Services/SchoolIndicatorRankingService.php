<?php

namespace App\Services;

use App\Traits\ReportHelperTrait;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SchoolIndicatorRankingService
{
    use ReportHelperTrait;

    /**
     * @return array{
     *     health: array{normal: array<string, array<string, mixed>>, cwsn: array<string, array<string, mixed>>},
     *     fitness: array{normal: array<string, array<string, mixed>>},
     *     cwsn_fitness: array{cwsn: array<string, array<string, mixed>>}
     * }
     */
    public function rankings(int $schoolId, int $termId, ?string $skillName, string $cwsnTestId): array
    {
        $schools = DB::table('schools')
            ->where('status', 1)
            ->get(['id', 'region', 'zonename'])
            ->keyBy(fn (object $school): int => (int) $school->id);

        $healthMetrics = $this->healthMetrics($termId);
        $fitnessMetrics = $this->fitnessMetrics($termId, $skillName);
        $cwsnFitnessMetrics = $this->cwsnFitnessMetrics($termId, $cwsnTestId);

        return [
            'health' => [
                'normal' => $this->rankScopes($healthMetrics['normal'], $schools, $schoolId),
                'cwsn' => $this->rankScopes($healthMetrics['cwsn'], $schools, $schoolId),
            ],
            'fitness' => [
                'normal' => $this->rankScopes($fitnessMetrics, $schools, $schoolId),
            ],
            'cwsn_fitness' => [
                'cwsn' => $this->rankScopes($cwsnFitnessMetrics, $schools, $schoolId),
            ],
        ];
    }

    /**
     * @return array{normal: array<int, array{positive_count: int, total_results: int}>, cwsn: array<int, array{positive_count: int, total_results: int}>}
     */
    private function healthMetrics(int $termId): array
    {
        $rows = DB::table('SeniorTestResults as r')
            ->join('students as s', 's.id', '=', 'r.StudentID')
            ->where('r.TermId', $termId)
            ->whereIn('r.TestTypeID', [18, 33])
            ->whereIn('s.is_pwd', ['0', '1'])
            ->whereIn('r.LEVEL', [
                'UW',
                'N',
                'OW',
                'OB',
                'Very Lean',
                'Healthy Fitness Zone',
                'Needs Improvement',
                'Health Risk',
            ])
            ->selectRaw('
                r.SchoolID as school_id,
                s.is_pwd,
                COUNT(*) as total_results,
                SUM(CASE WHEN r.LEVEL IN (?, ?) THEN 1 ELSE 0 END) as positive_count
            ', ['N', 'Healthy Fitness Zone'])
            ->groupBy('r.SchoolID', 's.is_pwd')
            ->get();

        $metrics = ['normal' => [], 'cwsn' => []];

        foreach ($rows as $row) {
            $group = (string) $row->is_pwd === '1' ? 'cwsn' : 'normal';
            $metrics[$group][(int) $row->school_id] = [
                'positive_count' => (int) $row->positive_count,
                'total_results' => (int) $row->total_results,
            ];
        }

        return $metrics;
    }

    /**
     * @return array<int, array{positive_count: int, total_results: int}>
     */
    private function fitnessMetrics(int $termId, ?string $skillName): array
    {
        $query = DB::table('SeniorTestResults as r')
            ->join('skill_reports as sr', 'sr.id', '=', 'r.TestTypeID')
            ->join('students as s', 's.id', '=', 'r.StudentID')
            ->where('r.TermId', $termId)
            ->where('s.is_pwd', '0')
            ->whereIn('r.TestTypeID', [16, 17, 19, 20, 21, 22, 23])
            ->whereNotNull('r.level')
            ->whereNotIn('r.level', ['', 'N.A.'])
            ->whereRaw("r.level REGEXP '^L[1-7]$'");

        if ($skillName !== null && $skillName !== '') {
            $query->where('sr.skill_name', $skillName);
        }

        $rows = $query
            ->selectRaw('
                r.SchoolID as school_id,
                COUNT(*) as total_results,
                SUM(CASE WHEN r.level = ? THEN 1 ELSE 0 END) as positive_count
            ', ['L7'])
            ->groupBy('r.SchoolID')
            ->get();

        return $rows->mapWithKeys(fn (object $row): array => [
            (int) $row->school_id => [
                'positive_count' => (int) $row->positive_count,
                'total_results' => (int) $row->total_results,
            ],
        ])->all();
    }

    /**
     * @return array<int, array{positive_count: int, total_results: int}>
     */
    private function cwsnFitnessMetrics(int $termId, string $selectedTestId): array
    {
        $testColumns = [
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

        $selectedTestColumns = $selectedTestId === 'all'
            ? $testColumns
            : [(int) $selectedTestId => $testColumns[(int) $selectedTestId]];
        $testTypes = DB::table('skill_reports as sr')
            ->join('TestTypeMaster as ttm', 'ttm.TestTypeID', '=', 'sr.TestTypeMasterID')
            ->whereIn('sr.id', array_keys($selectedTestColumns))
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

            if (! $benchmarks || ! isset($selectedTestColumns[$testId])) {
                continue;
            }

            $availableTestColumns[$testId] = $selectedTestColumns[$testId];
            $benchmarksByTest[$testId] = $benchmarks;
        }

        if ($availableTestColumns === []) {
            return [];
        }

        $query = DB::table('CwsnTestResultSummary as r')
            ->join('students as s', 's.id', '=', 'r.student_id')
            ->where('r.term_id', $termId)
            ->where('s.is_pwd', '1')
            ->whereIn('s.class_id', [5, 6, 7, 8, 9, 10, 11, 12])
            ->whereNotIn('s.status', ['transfer', 'deactivated'])
            ->select('r.school_id', 's.dob', 's.gender');

        foreach ($availableTestColumns as $testId => $scoreColumn) {
            $query->addSelect("r.$scoreColumn as cwsn_test_$testId");
        }

        $query->where(function ($scoreQuery) use ($availableTestColumns): void {
            foreach ($availableTestColumns as $scoreColumn) {
                $scoreQuery->orWhereNotNull("r.$scoreColumn");
            }
        });

        $metrics = [];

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
            $schoolId = (int) $row->school_id;
            $metrics[$schoolId] ??= ['positive_count' => 0, 'total_results' => 0];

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
                $metrics[$schoolId]['total_results']++;

                if ($outcome === 'HFZ') {
                    $metrics[$schoolId]['positive_count']++;
                }
            }
        }

        return $metrics;
    }

    /**
     * @param  array<int, array{positive_count: int, total_results: int}>  $metrics
     * @param  Collection<int, object>  $schools
     * @return array<string, array{rank: int|null, total_schools: int, positive_percentage: float|null, location: string|null}>
     */
    private function rankScopes(array $metrics, Collection $schools, int $targetSchoolId): array
    {
        $targetSchool = $schools->get($targetSchoolId);
        $targetMetric = $metrics[$targetSchoolId] ?? null;

        return [
            'national' => $this->rankInScope($metrics, $schools, $targetSchool, $targetMetric, null),
            'regional' => $this->rankInScope($metrics, $schools, $targetSchool, $targetMetric, 'region'),
            'zonal' => $this->rankInScope($metrics, $schools, $targetSchool, $targetMetric, 'zonename'),
        ];
    }

    /**
     * @param  array<int, array{positive_count: int, total_results: int}>  $metrics
     * @param  Collection<int, object>  $schools
     * @param  array{positive_count: int, total_results: int}|null  $targetMetric
     * @return array{rank: int|null, total_schools: int, positive_percentage: float|null, location: string|null}
     */
    private function rankInScope(
        array $metrics,
        Collection $schools,
        ?object $targetSchool,
        ?array $targetMetric,
        ?string $geographyColumn
    ): array {
        $location = $geographyColumn && $targetSchool
            ? trim((string) $targetSchool->$geographyColumn)
            : null;

        if (! $targetMetric || ($geographyColumn && $location === '')) {
            return [
                'rank' => null,
                'total_schools' => 0,
                'positive_percentage' => null,
                'location' => $location !== '' ? $location : null,
            ];
        }

        $targetPercentage = $targetMetric['total_results'] > 0
            ? ($targetMetric['positive_count'] / $targetMetric['total_results']) * 100
            : 0;
        $comparablePercentages = [];

        foreach ($metrics as $schoolId => $metric) {
            $school = $schools->get((int) $schoolId);
            if (! $school || $metric['total_results'] === 0) {
                continue;
            }

            if ($geographyColumn) {
                $schoolLocation = trim((string) $school->$geographyColumn);
                if ($schoolLocation === '' || strcasecmp($schoolLocation, (string) $location) !== 0) {
                    continue;
                }
            }

            $comparablePercentages[] = ($metric['positive_count'] / $metric['total_results']) * 100;
        }

        if ($comparablePercentages === []) {
            return [
                'rank' => null,
                'total_schools' => 0,
                'positive_percentage' => round($targetPercentage, 1),
                'location' => $location,
            ];
        }

        $rank = 1;
        foreach ($comparablePercentages as $percentage) {
            if ($percentage > $targetPercentage) {
                $rank++;
            }
        }

        return [
            'rank' => $rank,
            'total_schools' => count($comparablePercentages),
            'positive_percentage' => round($targetPercentage, 1),
            'location' => $location,
        ];
    }
}
