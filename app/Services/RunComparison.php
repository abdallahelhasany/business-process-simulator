<?php

namespace App\Services;

use App\Models\RunStepStat;
use App\Models\SimulationRun;
use Illuminate\Support\Facades\DB;

/**
 * Compares two saved runs from the database: headline numbers, per step stats,
 * and whether the bottleneck moved.
 */
class RunComparison
{
    /** @return array<string,mixed> */
    public function compare(SimulationRun $base, SimulationRun $other): array
    {
        $rows = DB::table('run_step_stats as a')
            ->leftJoin('run_step_stats as b', function ($join) use ($other) {
                $join->on('b.position', '=', 'a.position')->where('b.simulation_run_id', '=', $other->id);
            })
            ->where('a.simulation_run_id', $base->id)
            ->orderBy('a.position')
            ->get([
                'a.position', 'a.name as base_name', 'b.name as other_name',
                'a.capacity as base_capacity', 'b.capacity as other_capacity',
                'a.utilization as base_utilization', 'b.utilization as other_utilization',
                'a.avg_wait_minutes as base_wait', 'b.avg_wait_minutes as other_wait',
                'a.avg_service_minutes as base_service', 'b.avg_service_minutes as other_service',
                'a.max_queue_length as base_queue', 'b.max_queue_length as other_queue',
            ])
            ->map(fn ($r) => (array) $r)
            ->all();

        $moved = $base->bottleneck_position !== $other->bottleneck_position;

        return [
            'steps' => $rows,
            'throughput' => $this->delta($base->throughput_per_hour, $other->throughput_per_hour),
            'avg_total' => $this->delta($base->avg_total_minutes, $other->avg_total_minutes),
            'max_total' => $this->delta($base->max_total_minutes, $other->max_total_minutes),
            'bottleneck_moved' => $moved,
            'bottleneck_summary' => $this->summary($base, $other, $moved),
            'same_inputs' => $base->seed === $other->seed
                && $base->case_count === $other->case_count
                && abs($base->arrivals_per_hour - $other->arrivals_per_hour) < 1e-9,
        ];
    }

    /** @return array{base:float,other:float,change:float,percent:?float} */
    private function delta(float $base, float $other): array
    {
        return [
            'base' => $base,
            'other' => $other,
            'change' => $other - $base,
            'percent' => $base != 0.0 ? ($other - $base) / $base * 100 : null,
        ];
    }

    private function summary(SimulationRun $base, SimulationRun $other, bool $moved): string
    {
        if ($base->bottleneck_name === null && $other->bottleneck_name === null) {
            return 'Neither run has a bottleneck.';
        }
        if (! $moved) {
            return sprintf('The bottleneck did not move: it is still "%s".', $other->bottleneck_name);
        }

        return sprintf('The bottleneck moved from "%s" to "%s".', $base->bottleneck_name ?? 'none', $other->bottleneck_name ?? 'none');
    }
}
