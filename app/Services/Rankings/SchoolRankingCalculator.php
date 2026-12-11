<?php

namespace App\Services\Rankings;

/**
 * Ranks schools by result rate for each indicator, nationally and within their region and zone.
 *
 * - The rate is positive ÷ total × 100, to one decimal.
 * - Only schools with at least the indicator's minimum number of results are ranked; the others keep their rate but get no rank.
 *   Health and fitness use services.rankings.minimum_results; CWSN fitness, which has far fewer results, uses cwsn_minimum_results.
 * - Schools with the same rate share a rank, and the next rank skips (80, 75, 75, 70 → 1, 2, 2, 4).
 * - Regions and zones are matched by name, ignoring case and surrounding spaces; a school without one gets no rank there.
 */
class SchoolRankingCalculator
{
    private const SCOPES = ['regional' => 'region', 'zonal' => 'zone'];

    /**
     * The minimum number of results a school needs to be ranked, per indicator.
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

    private function rateKey(float $rate): string
    {
        return number_format($rate, 1, '.', '');
    }

    private function scopeName(?string $name): ?string
    {
        $name = trim((string) $name);

        return $name === '' ? null : $name;
    }

    private function scopeKey(string $name): string
    {
        return mb_strtolower($name);
    }
}
