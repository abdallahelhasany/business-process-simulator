<?php

namespace App\Actions;

use App\Models\BusinessProcess;
use App\Models\SimulationRun;
use App\Models\User;
use App\Simulation\SimulationConfig;
use App\Simulation\SimulationEngine;
use App\Simulation\SimulationResult;
use App\Simulation\StepDefinition;
use Illuminate\Support\Facades\DB;

class RunSimulation
{
    public function __construct(private readonly SimulationEngine $engine) {}

    /**
     * Run the process as it is now and save the run with everything needed to reproduce it.
     *
     * @param  list<StepDefinition>|null  $steps  Use these steps instead of the process's current ones (what-if).
     */
    public function handle(
        User $user,
        BusinessProcess $process,
        int $caseCount,
        float $arrivalsPerHour,
        ?int $seed = null,
        ?string $name = null,
        ?array $steps = null,
        ?SimulationRun $baseline = null,
    ): SimulationRun {
        $steps ??= $process->steps()->get()->map(fn ($s) => $s->toDefinition())->all();
        $seed ??= random_int(1, 2_000_000_000);

        $result = $this->engine->run(new SimulationConfig($steps, $caseCount, $arrivalsPerHour, $seed));

        return DB::transaction(fn () => $this->store($user, $process, $result, $caseCount, $arrivalsPerHour, $seed, $name, $baseline));
    }

    private function store(User $user, BusinessProcess $process, SimulationResult $result, int $caseCount, float $rate, int $seed, ?string $name, ?SimulationRun $baseline): SimulationRun
    {
        $b = $result->summary['bottleneck'];
        $run = SimulationRun::create([
            'user_id' => $user->id,
            'business_process_id' => $process->id,
            'baseline_run_id' => $baseline?->id,
            'name' => $name ?: ($baseline ? 'What-if of run #'.$baseline->id : 'Run of '.now()->format('M j, H:i')),
            'seed' => $seed,
            'case_count' => $caseCount,
            'arrivals_per_hour' => $rate,
            'completed_cases' => $result->summary['cases'],
            'horizon_minutes' => $result->summary['horizon_minutes'],
            'avg_total_minutes' => $result->summary['avg_total_minutes'],
            'max_total_minutes' => $result->summary['max_total_minutes'],
            'throughput_per_hour' => $result->summary['throughput_per_hour'],
            'bottleneck_position' => $b['position'],
            'bottleneck_name' => $b['name'],
            'bottleneck_utilization' => $b['utilization'],
            'bottleneck_has_queue' => $b['has_queue'],
            'bottleneck_queue_growing' => $b['queue_growing'],
            'bottleneck_explanation' => $b['explanation'],
        ]);

        $run->stepStats()->createMany(array_map(static fn (array $s) => [
            'position' => $s['position'], 'name' => $s['name'], 'capacity' => $s['capacity'],
            'min_minutes' => $s['min_minutes'], 'max_minutes' => $s['max_minutes'], 'served' => $s['served'],
            'avg_service_minutes' => $s['avg_service_minutes'], 'avg_wait_minutes' => $s['avg_wait_minutes'],
            'max_wait_minutes' => $s['max_wait_minutes'], 'avg_queue_length' => $s['avg_queue_length'],
            'max_queue_length' => $s['max_queue_length'], 'utilization' => $s['utilization'], 'wait_share' => $s['wait_share'],
        ], $result->steps));

        foreach (array_chunk($result->cases, 200) as $chunk) {
            $run->cases()->createMany(array_map(static fn (array $c) => [
                'case_number' => $c['case_number'], 'arrived_at' => $c['arrived_at'], 'finished_at' => $c['finished_at'],
                'total_minutes' => $c['total_minutes'], 'wait_minutes' => $c['wait_minutes'],
                'service_minutes' => $c['service_minutes'], 'parts' => $c['parts'],
            ], $chunk));
        }

        return $run;
    }
}
