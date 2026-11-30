<?php

namespace Tests\Unit;

use App\Traits\ReportHelperTrait;
use PHPUnit\Framework\TestCase;

class CwsnFitnessOutcomeTest extends TestCase
{
    public function test_it_classifies_cwsn_fitness_scores_using_benchmark_thresholds(): void
    {
        $classifier = new class
        {
            use ReportHelperTrait;

            public function classify(float $score, object $benchmark): string
            {
                return $this->classifyCwsnFitnessOutcome($score, $benchmark);
            }
        };
        $benchmark = (object) ['ni' => 2, 'hfz' => 5];

        self::assertSame('NI', $classifier->classify(2, $benchmark));
        self::assertSame('AFZ', $classifier->classify(3.5, $benchmark));
        self::assertSame('HFZ', $classifier->classify(5, $benchmark));
    }
}
