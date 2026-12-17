<?php

namespace App\Services\Rankings;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * State and district health and fitness rates for the dashboard's India map, over every GoForFit and CISCE school.
 *
 * It only reads school_indicator_totals, which the nightly rankings:build saves (one row per school, per source),
 * so the map uses the same numbers as the school rankings and calls no API while the page loads.
 * A state's rate is its schools' positive results ÷ their results, so big schools weigh more (as in the rankings).
 *
 * Example (health, Uttar Pradesh): 176 schools, 31,204 healthy of 86,700 BMI results → 36.0%.
 */
class StateIndicatorMap
{
    /**
     * The indicators the map can show; CWSN fitness has too few schools per state to map.
     *
     * @var array<int, string>
     */
    public const INDICATORS = ['health', 'fitness'];

    /**
     * A state gets a rate (and a colour on the map) only with at least this many schools and results, so a state
     * with one or two schools is not coloured as if its rate stood for the whole state. Districts have no minimum.
     */
    public const MINIMUM_SCHOOLS = 3;

    public const MINIMUM_RESULTS = 100;

    /**
     * Lower bounds (%) of the map's colour steps above the first one: below 20, 20–30, 30–40, 40–50 and 50 or more.
     *
     * @var array<int, int>
     */
    public const BANDS = [20, 30, 40, 50];

    /**
     * Map id (from public/assets/uploads/map.svg) and display name of every state and union territory.
     *
     * @var array<string, string>
     */
    public const STATES = [
        'INAN' => 'Andaman and Nicobar Islands',
        'INAP' => 'Andhra Pradesh',
        'INAR' => 'Arunachal Pradesh',
        'INAS' => 'Assam',
        'INBR' => 'Bihar',
        'INCH' => 'Chandigarh',
        'INCT' => 'Chhattisgarh',
        'INDH' => 'Dadra and Nagar Haveli and Daman and Diu',
        'INDL' => 'Delhi',
        'INGA' => 'Goa',
        'INGJ' => 'Gujarat',
        'INHR' => 'Haryana',
        'INHP' => 'Himachal Pradesh',
        'INJK' => 'Jammu and Kashmir',
        'INJH' => 'Jharkhand',
        'INKA' => 'Karnataka',
        'INKL' => 'Kerala',
        'INLA' => 'Ladakh',
        'INLD' => 'Lakshadweep',
        'INMP' => 'Madhya Pradesh',
        'INMH' => 'Maharashtra',
        'INMN' => 'Manipur',
        'INML' => 'Meghalaya',
        'INMZ' => 'Mizoram',
        'INNL' => 'Nagaland',
        'INOR' => 'Odisha',
        'INPY' => 'Puducherry',
        'INPB' => 'Punjab',
        'INRJ' => 'Rajasthan',
        'INSK' => 'Sikkim',
        'INTN' => 'Tamil Nadu',
        'INTG' => 'Telangana',
        'INTR' => 'Tripura',
        'INUP' => 'Uttar Pradesh',
        'INUT' => 'Uttarakhand',
        'INWB' => 'West Bengal',
    ];

    /**
     * Other spellings found in school records, as the key stateKey() makes of them, and the map id they belong to.
     *
     * @var array<string, string>
     */
    private const STATE_ALIASES = [
        'andamanandnicobar' => 'INAN',
        'newdelhi' => 'INDL',
        'nctofdelhi' => 'INDL',
        'dadarandnagarhaveli' => 'INDH',
        'dadraandnagarhaveli' => 'INDH',
        'damananddiu' => 'INDH',
        'orissa' => 'INOR',
        'pondicherry' => 'INPY',
        'uttaranchal' => 'INUT',
        'chattisgarh' => 'INCT',
        'jammukashmir' => 'INJK',
    ];

    /**
     * The map data of an academic year, read from school_indicator_totals.
     *
     * @param  ?string  $schoolState  The state of the school viewing the dashboard, as written in its record.
     * @param  ?string  $schoolCode  The code of the school viewing the dashboard, marked as its own school in the district school lists.
     * @return array{available: bool, updated_at: ?string, sources: array<string, int>, school_state: ?string, school_name: ?string, state_names: array<string, string>, minimum_schools: int, minimum_results: int, bands: array<int, int>, indicators: array<string, array<string, mixed>>}
     */
    public function forAcademicYear(string $academicYear, ?string $schoolState, ?string $schoolCode = null): array
    {
        $rows = DB::table('school_indicator_totals')
            ->where('academic_year', $academicYear)
            ->get(['source', 'school_code', 'school_name', 'state', 'district', 'health_positive', 'health_total', 'fitness_positive', 'fitness_total', 'generated_at'])
            ->map(fn (object $row): array => (array) $row)
            ->all();

        return $this->summarize($rows, $schoolState, $schoolCode);
    }

    /**
     * Adds the schools' results up per state and per district, for each indicator.
     *
     * Schools whose state can't be matched to the map still count in the national total and in "unmapped".
     * States below the minimum schools or results get no rate and no positive count ("enough" is false); every district gets a rate.
     * Districts are matched ignoring case and extra spaces; a school without a district counts as "District not recorded".
     *
     * Every district also lists its schools, best rate first ("school_results" as [positive, total, name]).
     * "own_school" is the position of the viewing school in that list, or null.
     *
     * Example: 3 Delhi schools with 50/100, 30/100 and 20/100 healthy results → Delhi 100/300 = 33.3%, band 2 (30–40).
     *
     * @param  array<int, array{source: string, school_code?: ?string, school_name?: ?string, state: ?string, district: ?string, health_positive: int|string, health_total: int|string, fitness_positive: int|string, fitness_total: int|string, generated_at?: ?string}>  $rows
     * @return array{available: bool, updated_at: ?string, sources: array<string, int>, school_state: ?string, school_name: ?string, state_names: array<string, string>, minimum_schools: int, minimum_results: int, bands: array<int, int>, indicators: array<string, array<string, mixed>>}
     */
    public function summarize(array $rows, ?string $schoolState, ?string $schoolCode = null): array
    {
        $ownSchoolCode = mb_strtolower(trim((string) $schoolCode));
        $ownSchoolName = null;
        $sources = [];
        $sourceUpdatedAt = [];
        $indicators = [];

        foreach (self::INDICATORS as $indicator) {
            $indicators[$indicator] = [
                'national' => ['positive' => 0, 'total' => 0, 'schools' => 0],
                'states' => [],
                'unmapped' => ['schools' => 0, 'total' => 0],
            ];
        }

        foreach ($rows as $row) {
            $source = (string) $row['source'];
            $sources[$source] = ($sources[$source] ?? 0) + 1;

            if (filled($row['generated_at'] ?? null)) {
                $sourceUpdatedAt[$source] = max($sourceUpdatedAt[$source] ?? '', (string) $row['generated_at']);
            }

            $stateCode = $this->stateCode($row['state'] ?? null);
            $districtName = $this->cleanName($row['district'] ?? null);
            $districtKey = $districtName === '' ? '' : mb_strtolower($districtName);
            $isOwnSchool = $ownSchoolCode !== '' && mb_strtolower(trim((string) ($row['school_code'] ?? ''))) === $ownSchoolCode;

            if ($isOwnSchool) {
                $ownSchoolName = $this->cleanName($row['school_name'] ?? null) ?: null;
            }

            foreach (self::INDICATORS as $indicator) {
                $total = max(0, (int) $row[$indicator.'_total']);

                if ($total === 0) {
                    continue;
                }

                $positive = min($total, max(0, (int) $row[$indicator.'_positive']));
                $this->addSchool($indicators[$indicator]['national'], $positive, $total);

                if ($stateCode === null) {
                    $indicators[$indicator]['unmapped']['schools']++;
                    $indicators[$indicator]['unmapped']['total'] += $total;

                    continue;
                }

                $indicators[$indicator]['states'][$stateCode] ??= ['positive' => 0, 'total' => 0, 'schools' => 0, 'districts' => []];
                $this->addSchool($indicators[$indicator]['states'][$stateCode], $positive, $total);
                $indicators[$indicator]['states'][$stateCode]['districts'][$districtKey] ??= [
                    'name' => $districtName === '' ? 'District not recorded' : $districtName,
                    'positive' => 0,
                    'total' => 0,
                    'schools' => 0,
                    'members' => [],
                ];
                $this->addSchool($indicators[$indicator]['states'][$stateCode]['districts'][$districtKey], $positive, $total);
                $indicators[$indicator]['states'][$stateCode]['districts'][$districtKey]['members'][] = [
                    $positive,
                    $total,
                    $isOwnSchool,
                    $this->cleanName($row['school_name'] ?? null) ?: 'School '.trim((string) ($row['school_code'] ?? '')),
                ];
            }
        }

        foreach ($indicators as $indicator => $data) {
            $states = [];

            foreach ($data['states'] as $code => $state) {
                $districts = array_map(fn (array $district): array => $this->ratedDistrict($district), array_values($state['districts']));
                $states[$code] = [
                    'code' => $code,
                    'name' => self::STATES[$code],
                    ...$this->rated($state),
                    'districts' => $this->sortedByRate($districts),
                ];
            }

            $national = $data['national'];
            $indicators[$indicator] = [
                'national' => [
                    ...$national,
                    'percentage' => $national['total'] > 0 ? round($national['positive'] / $national['total'] * 100, 1) : null,
                    'states' => count($states),
                ],
                'states' => $this->sortedByRate($states),
                'unmapped' => $data['unmapped'],
            ];
        }

        $updatedAt = $sourceUpdatedAt === [] ? null : min($sourceUpdatedAt);

        return [
            'available' => $rows !== [],
            'updated_at' => $updatedAt === null ? null : CarbonImmutable::parse($updatedAt)->format('j M Y, H:i'),
            'sources' => $sources,
            'school_state' => $this->stateCode($schoolState),
            'school_name' => $ownSchoolName,
            'state_names' => self::STATES,
            'minimum_schools' => self::MINIMUM_SCHOOLS,
            'minimum_results' => self::MINIMUM_RESULTS,
            'bands' => self::BANDS,
            'indicators' => $indicators,
        ];
    }

    /**
     * The map id of a state as written in a school record, or null when it matches no state.
     *
     * Example: " New Delhi " → "INDL"; "Dadar & Nagar Haveli" → "INDH"; "Uttar Pradesh " → "INUP"; "" → null.
     */
    public function stateCode(?string $state): ?string
    {
        $key = $this->stateKey($state);

        if ($key === '') {
            return null;
        }

        static $codesByKey = null;
        $codesByKey ??= [...array_flip(array_map(fn (string $name): string => $this->stateKey($name), self::STATES)), ...self::STATE_ALIASES];

        return $codesByKey[$key] ?? null;
    }

    /**
     * A state name reduced to lower-case letters, with "&" read as "and": "Jammu & Kashmir " → "jammuandkashmir".
     */
    private function stateKey(?string $state): string
    {
        return (string) preg_replace('/[^a-z]/', '', str_replace('&', 'and', mb_strtolower((string) $state)));
    }

    /**
     * A name with surrounding and repeated spaces removed: "  Kanpur   Nagar " → "Kanpur Nagar".
     */
    private function cleanName(?string $name): string
    {
        return trim((string) preg_replace('/\s+/', ' ', (string) $name));
    }

    /**
     * Adds one school's results to an area's counts.
     *
     * @param  array{positive: int, total: int, schools: int}  $area
     */
    private function addSchool(array &$area, int $positive, int $total): void
    {
        $area['positive'] += $positive;
        $area['total'] += $total;
        $area['schools']++;
    }

    /**
     * An area's counts with its rate and colour step, or with no rate and no positive count when it is below the minimums.
     *
     * Example: 100 healthy of 300 results in 3 schools → percentage 33.3, band 2, enough true.
     *          40 healthy of 200 results in 1 school → no rate; with $applyMinimums false (districts) → 20.0, band 1.
     *
     * @param  array{positive: int, total: int, schools: int, name?: string}  $area
     * @return array{positive: ?int, total: int, schools: int, percentage: ?float, band: ?int, enough: bool, name?: string}
     */
    private function rated(array $area, bool $applyMinimums = true): array
    {
        $enough = $applyMinimums
            ? $area['schools'] >= self::MINIMUM_SCHOOLS && $area['total'] >= self::MINIMUM_RESULTS
            : $area['total'] > 0;
        $percentage = $enough ? round($area['positive'] / $area['total'] * 100, 1) : null;

        return [
            ...$area,
            'positive' => $enough ? $area['positive'] : null,
            'percentage' => $percentage,
            'band' => $percentage === null ? null : count(array_filter(self::BANDS, fn (int $bound): bool => $percentage >= $bound)),
            'enough' => $enough,
        ];
    }

    /**
     * A district's counts and rate (whatever its number of schools), with its schools' results.
     *
     * Example: A 20/100, B 60/100 (the viewing school) and C 30/50 → school_results [[60, 100, 'B'], [30, 50, 'C'], [20, 100, 'A']]
     * (both 60%, the one with more results first, then 20%) and own_school 0.
     *
     * @param  array{name: string, positive: int, total: int, schools: int, members: array<int, array{0: int, 1: int, 2: bool, 3: string}>}  $district
     * @return array<string, mixed>
     */
    private function ratedDistrict(array $district): array
    {
        $members = $district['members'];
        unset($district['members']);
        $rated = $this->rated($district, applyMinimums: false);
        usort($members, fn (array $first, array $second): int => [$second[0] / $second[1], $second[1]] <=> [$first[0] / $first[1], $first[1]]);
        $ownPosition = array_search(true, array_column($members, 2), true);

        return [
            ...$rated,
            'school_results' => array_map(fn (array $member): array => [$member[0], $member[1], $member[3]], $members),
            'own_school' => $ownPosition === false ? null : $ownPosition,
        ];
    }

    /**
     * Areas with a rate first, highest rate first (more results first on a tie), then the others by results.
     *
     * @param  array<array-key, array{percentage: ?float, total: int}>  $areas
     * @return array<int, array<string, mixed>>
     */
    private function sortedByRate(array $areas): array
    {
        usort($areas, fn (array $first, array $second): int => [$second['percentage'] !== null, $second['percentage'], $second['total']]
            <=> [$first['percentage'] !== null, $first['percentage'], $first['total']]);

        return $areas;
    }
}
