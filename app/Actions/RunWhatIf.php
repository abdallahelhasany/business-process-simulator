<?php

namespace App\Actions;

use App\Models\SimulationRun;
use App\Models\User;
use App\Simulation\StepDefinition;

class RunWhatIf
{
    public function __construct(private readonly RunSimulation $simulate) {}

    /**
     * Re-run a saved run with different capacities. Same seed, same case count, same arrival rate
     * and same service ranges as the baseline, so only the capacity change differs.
     *
     * @param  array<int,int>  $capacities  step position => new server count
     */
    public function handle(User $user, SimulationRun $baseline, array $capacities, ?string $name = null): SimulationRun
    {
        $steps = $baseline->stepStats->map(function ($s) use ($capacities) {
            return new StepDefinition($s->name, (int) ($capacities[$s->position] ?? $s->capacity), $s->min_minutes, $s->max_minutes);
        })->all();

        $changes = [];
        foreach ($baseline->stepStats as $s) {
            $new = (int) ($capacities[$s->position] ?? $s->capacity);
            if ($new !== $s->capacity) {
                $changes[] = $s->name.' '.$s->capacity.' to '.$new;
            }
        }

        return $this->simulate->handle(
            $user,
            $baseline->process,
            $baseline->case_count,
            $baseline->arrivals_per_hour,
            $baseline->seed,
            $name ?: 'What-if: '.($changes === [] ? 'no change' : implode(', ', $changes)),
            $steps,
            $baseline,
        );
    }
}
