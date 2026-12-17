<?php

namespace App\Services\Rankings;

/**
 * STAGE 4 of the school rankings: ranks schools by result rate for each indicator, nationally and within their
 * region and zone. It only calculates; SchoolRankingBuilder reads the totals and saves the result.
 *
 * - The rate is positive ÷ total × 100, to one decimal.
 * - Only schools with at least the indicator's minimum number of results are ranked; the others keep their rate but get no rank.
 *   Health and fitness use services.rankings.minimum_results; CWSN fitness, which has far fewer results, uses cwsn_minimum_results.
 * - Schools with the same rate share a rank, and the next rank skips (80, 75, 75, 70 → 1, 2, 2, 4).
 * - Regions and zones are matched by name, ignoring case and surrounding spaces; a school without one gets no rank there.
 */
class SchoolRankingCalculator
{
    /**
     * The scopes ranked besides national, and the school field each one groups by.
     */
    private const SCOPES = ['regional' => 'region', 'zonal' => 'zone'];

    /**
     * The minimum number of results a school needs to be ranked, per indicator.
     *
     * Read from config/services.php (rankings.minimum_results = RANKINGS_MINIMUM_RESULTS, default 100;
     * rankings.cwsn_minimum_results = RANKINGS_CWSN_MINIMUM_RESULTS, default 20).
     * Example: ['health' => 100, 'fitness' => 100, 'cwsn_fitness' => 20]. The dashboard shows the same numbers.
     *
     * @return array{health: int, fitness: int, cwsn_fitness: int}
     */
    public static function minimumResultsFromConfig(): array
    {
        $minimum = (int) config('services.rankings.minimum_results');

        return [
            'health' => $minimum,
            'fitness' => $minimum,
            'cwsn_fitness' => (int) config('services.rankings.cwsn_minimum_results'),
        ];
    }

    /**
     * Ranks every school for every indicator and returns one row per school per indicator.
     *
     * For each indicator:
     * 1. Skip schools with 0 results for it (they get no row, so the dashboard shows nothing for that indicator).
     * 2. Work out each school's percentage (positive ÷ total × 100, one decimal) and whether it is eligible
     *    (total >= minimum results).
     * 3. National rank: rank the percentages of all eligible schools.
     * 4. Regional and zonal ranks: group the eligible schools by region / zone name (lower-cased) and rank each group.
     * 5. Build the rows. A school that is not eligible keeps its percentage but gets null ranks.
     *    The *_total fields are the number of eligible schools in that scope.
     *
     * Example (health, zone NI-I, minimum 100):
     *   School  Results  %     Rank
     *   A       300      45.0  1
     *   B       250      38.2  2
     *   132905  528      30.3  3      ← 2 schools higher → rank 3, zonal_total 7
     *   D       400      30.3  3      (same rate, same rank)
     *   E       150      28.0  5      (rank 4 is skipped)
     *   F       120      22.5  6
     *   G       110      18.0  7
     *   H        40      60.0  null   (only 40 results: not ranked, not counted in the 7)
     *
     * @param  array<string, int>  $minimumResults  keyed by indicator
     * @param  iterable<array{school_code: string, source: string, region: ?string, zone: ?string, health: array{positive: int, total: int}, fitness: array{positive: int, total: int}, cwsn_fitness: array{positive: int, total: int}}>  $schools
     * @return array<int, array{school_code: string, source: string, indicator: string, positive: int, total: int, percentage: float, national_rank: ?int, national_total: int, regional_name: ?string, regional_rank: ?int, regional_total: int, zonal_name: ?string, zonal_rank: ?int, zonal_total: int}>
     */
    public function rank(iterable $schools, array $minimumResults): array
    {
        $rankings = [];

        foreach (SchoolIndicatorTotals::INDICATORS as $indicator) {
            $indicatorRows = [];

            foreach ($schools as $school) {
                $total = (int) $school[$indicator]['total'];

                if ($total === 0) {
                    continue;
                }

                $indicatorRows[] = [
                    'school_code' => $school['school_code'],
                    'source' => $school['source'],
                    'indicator' => $indicator,
                    'positive' => (int) $school[$indicator]['positive'],
                    'total' => $total,
                    'percentage' => round(((int) $school[$indicator]['positive'] / $total) * 100, 1),
                    'eligible' => $total >= $minimumResults[$indicator],
                    'regional_name' => $this->scopeName($school['region'] ?? null),
                    'zonal_name' => $this->scopeName($school['zone'] ?? null),
                ];
            }

            $eligibleRates = array_column(array_filter($indicatorRows, fn (array $row): bool => $row['eligible']), 'percentage');
            $nationalRanks = $this->ranksByRate($eligibleRates);
            $scopeRates = [];

            foreach ($indicatorRows as $row) {
                foreach (array_keys(self::SCOPES) as $scope) {
                    if ($row['eligible'] && $row[$scope.'_name'] !== null) {
                        $scopeRates[$scope][$this->scopeKey($row[$scope.'_name'])][] = $row['percentage'];
                    }
                }
            }

            $scopeRanks = [];

            foreach ($scopeRates as $scope => $ratesByName) {
                foreach ($ratesByName as $key => $rates) {
                    $scopeRanks[$scope][$key] = $this->ranksByRate($rates);
                }
            }

            foreach ($indicatorRows as $row) {
                $ranking = [
                    'school_code' => $row['school_code'],
                    'source' => $row['source'],
                    'indicator' => $indicator,
                    'positive' => $row['positive'],
                    'total' => $row['total'],
                    'percentage' => $row['percentage'],
                    'national_rank' => $row['eligible'] ? $nationalRanks[$this->rateKey($row['percentage'])] : null,
                    'national_total' => count($eligibleRates),
                ];

                foreach (array_keys(self::SCOPES) as $scope) {
                    $name = $row[$scope.'_name'];
                    $key = $name === null ? null : $this->scopeKey($name);
                    $ranking[$scope.'_name'] = $name;
                    $ranking[$scope.'_rank'] = $row['eligible'] && $key !== null ? $scopeRanks[$scope][$key][$this->rateKey($row['percentage'])] : null;
                    $ranking[$scope.'_total'] = $key === null ? 0 : count($scopeRates[$scope][$key] ?? []);
                }

                $rankings[] = $ranking;
            }
        }

        return $rankings;
    }

    /**
     * The rank of each rate among the given rates: 1 + the number of higher rates, so equal rates share a rank.
     *
     * The rates are sorted from high to low; the first position of each rate is its rank.
     * Example: [70.0, 80.0, 75.0, 75.0] → sorted 80, 75, 75, 70 → ['80.0' => 1, '75.0' => 2, '70.0' => 4].
     *
     * @param  array<int, float>  $rates
     * @return array<string, int>
     */
    private function ranksByRate(array $rates): array
    {
        rsort($rates);
        $ranks = [];

        foreach ($rates as $position => $rate) {
            $ranks[$this->rateKey($rate)] ??= $position + 1;
        }

        return $ranks;
    }

    /**
     * A rate as text with one decimal, to use as an array key (a float can't be one). Example: 30.3 → "30.3"; 32 → "32.0".
     */
    private function rateKey(float $rate): string
    {
        return number_format($rate, 1, '.', '');
    }

    /**
     * A region or zone name, trimmed; an empty one becomes null (no rank in that scope). Example: " NI-I " → "NI-I".
     */
    private function scopeName(?string $name): ?string
    {
        $name = trim((string) $name);

        return $name === '' ? null : $name;
    }

    /**
     * The key schools are grouped by in a scope: the name in lower case, so "North India" and "north india" match.
     * Names that are spelled differently ("North India" and "North-India") are still different groups.
     */
    private function scopeKey(string $name): string
    {
        return mb_strtolower($name);
    }
}
