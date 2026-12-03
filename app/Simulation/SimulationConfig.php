<?php

namespace App\Simulation;

use InvalidArgumentException;

final readonly class SimulationConfig
{
    /**
     * @param  list<StepDefinition>  $steps
     * @param  float  $arrivalsPerHour  Mean arrival rate (Poisson). Zero or less means every case is waiting at time zero.
     */
    public function __construct(
        public array $steps,
        public int $caseCount,
        public float $arrivalsPerHour,
        public int $seed,
    ) {
        if ($steps === []) {
            throw new InvalidArgumentException('A process needs at least one step.');
        }
        if ($caseCount < 0) {
            throw new InvalidArgumentException('Case count cannot be negative.');
        }
    }
}
