<?php

namespace App\Simulation;

/**
 * Plain data returned by the engine.
 *
 * steps: per step stats, in process order.
 * cases: per case timeline, each with its parts (arrived, started, finished, wait, service per step).
 * summary: headline numbers for the whole run.
 */
final readonly class SimulationResult
{
    /**
     * @param  list<array<string,mixed>>  $steps
     * @param  list<array<string,mixed>>  $cases
     * @param  array<string,mixed>  $summary
     */
    public function __construct(
        public array $steps,
        public array $cases,
        public array $summary,
    ) {}
}
