<?php

namespace App\Simulation;

use SplMinHeap;

/**
 * Discrete event simulation of a tandem queue: ordered steps, each with a number
 * of identical parallel servers and a first-come-first-served waiting line.
 *
 * Times are in minutes from the moment the first case is ready (t = 0).
 *
 * Random draws are made once per case and step as a uniform number in [0, 1) and
 * only then mapped to a service time. Because the draw order never depends on
 * capacity, a what-if that changes capacity sees exactly the same cases and
 * the same service demands, so any difference between two runs is caused by the change.
 *
 * The engine has no framework or database dependency.
 */
final class SimulationEngine
{
    private const SERVICE_STREAM_SALT = 0x9E3779B9;

    public function run(SimulationConfig $config): SimulationResult
    {
        $steps = $config->steps;
        $n = $config->caseCount;

        if ($n === 0) {
            return $this->emptyResult($config);
        }

        $arrivals = $this->arrivalTimes($config);
        $demand = $this->serviceDemands($config);

        /** @var array<int,float> $readyAt time each case is ready for the current step */
        $readyAt = $arrivals;
        $perStep = [];
        $timeline = array_fill(0, $n, []);

        foreach ($steps as $s => $step) {
            $order = array_keys($readyAt);
            usort($order, static fn (int $a, int $b): int => [$readyAt[$a], $a] <=> [$readyAt[$b], $b]);

            $servers = new SplMinHeap;
            for ($i = 0; $i < $step->capacity; $i++) {
                $servers->insert(0.0);
            }

            $rows = [];
            $nextReady = [];
            foreach ($order as $c) {
                $service = $step->minMinutes + $demand[$c][$s] * ($step->maxMinutes - $step->minMinutes);
                $free = $servers->extract();
                $start = max($readyAt[$c], $free);
                $end = $start + $service;
                $servers->insert($end);

                $rows[$c] = ['ready' => $readyAt[$c], 'start' => $start, 'end' => $end, 'service' => $service, 'wait' => $start - $readyAt[$c]];
                $nextReady[$c] = $end;
            }
            ksort($rows);
            ksort($nextReady);
            $readyAt = $nextReady;
            $perStep[$s] = $rows;

            foreach ($rows as $c => $r) {
                $timeline[$c][] = [
                    'step' => $s + 1,
                    'name' => $step->name,
                    'arrived' => $r['ready'],
                    'started' => $r['start'],
                    'finished' => $r['end'],
                    'wait' => $r['wait'],
                    'service' => $r['service'],
                ];
            }
        }

        $horizon = max($readyAt);
        $cases = [];
        $totalSum = 0.0;
        $firstArrival = min($arrivals);
        foreach ($timeline as $c => $parts) {
            $total = $readyAt[$c] - $arrivals[$c];
            $totalSum += $total;
            $cases[] = [
                'case_number' => $c + 1,
                'arrived_at' => $arrivals[$c],
                'finished_at' => $readyAt[$c],
                'total_minutes' => $total,
                'wait_minutes' => array_sum(array_column($parts, 'wait')),
                'service_minutes' => array_sum(array_column($parts, 'service')),
                'parts' => $parts,
            ];
        }

        $stepStats = [];
        $totalWait = array_sum(array_map(static fn (array $rows): float => array_sum(array_column($rows, 'wait')), $perStep));
        foreach ($steps as $s => $step) {
            $stepStats[] = $this->stepStats($s, $step, $perStep[$s], $horizon, $totalWait);
        }

        $summary = [
            'cases' => $n,
            'horizon_minutes' => $horizon,
            'first_arrival' => $firstArrival,
            'avg_total_minutes' => $totalSum / $n,
            'max_total_minutes' => max(array_column($cases, 'total_minutes')),
            'throughput_per_hour' => $horizon > 0 ? $n / $horizon * 60 : 0.0,
        ];

        $bottleneck = (new BottleneckAnalyzer)->analyze($stepStats, $cases, $config);
        $summary['bottleneck'] = $bottleneck;

        return new SimulationResult($stepStats, $cases, $summary);
    }

    /** @return list<float> */
    private function arrivalTimes(SimulationConfig $config): array
    {
        $rng = new SeededRandom($config->seed);
        $times = [];
        $clock = 0.0;
        $meanGap = $config->arrivalsPerHour > 0 ? 60 / $config->arrivalsPerHour : 0.0;
        for ($i = 0; $i < $config->caseCount; $i++) {
            $u = $rng->next();
            if ($i > 0) {
                $clock += $meanGap > 0 ? -$meanGap * log(1 - $u) : 0.0;
            }
            $times[] = $clock;
        }

        return $times;
    }

    /** @return list<list<float>> */
    private function serviceDemands(SimulationConfig $config): array
    {
        $rng = new SeededRandom($config->seed ^ self::SERVICE_STREAM_SALT);
        $stepCount = count($config->steps);
        $demand = [];
        for ($c = 0; $c < $config->caseCount; $c++) {
            $row = [];
            for ($s = 0; $s < $stepCount; $s++) {
                $row[] = $rng->next();
            }
            $demand[] = $row;
        }

        return $demand;
    }

    /**
     * @param  array<int,array{ready:float,start:float,end:float,service:float,wait:float}>  $rows
     * @return array<string,mixed>
     */
    private function stepStats(int $s, StepDefinition $step, array $rows, float $horizon, float $totalWait): array
    {
        $served = count($rows);
        $busy = array_sum(array_column($rows, 'service'));
        $waitSum = array_sum(array_column($rows, 'wait'));
        $events = [];
        foreach ($rows as $r) {
            if ($r['wait'] > 0) {
                $events[] = [$r['ready'], 1];
                $events[] = [$r['start'], -1];
            }
        }
        usort($events, static fn (array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
        $queue = 0;
        $maxQueue = 0;
        foreach ($events as [, $delta]) {
            $queue += $delta;
            $maxQueue = max($maxQueue, $queue);
        }

        return [
            'position' => $s + 1,
            'name' => $step->name,
            'capacity' => $step->capacity,
            'min_minutes' => $step->minMinutes,
            'max_minutes' => $step->maxMinutes,
            'served' => $served,
            'avg_service_minutes' => $served > 0 ? $busy / $served : 0.0,
            'avg_wait_minutes' => $served > 0 ? $waitSum / $served : 0.0,
            'max_wait_minutes' => $served > 0 ? max(array_column($rows, 'wait')) : 0.0,
            'avg_queue_length' => $horizon > 0 ? $waitSum / $horizon : 0.0,
            'max_queue_length' => $maxQueue,
            'utilization' => $horizon > 0 ? $busy / ($step->capacity * $horizon) : 0.0,
            'busy_minutes' => $busy,
            'wait_total_minutes' => $waitSum,
            'wait_share' => $totalWait > 0 ? $waitSum / $totalWait : 0.0,
        ];
    }

    private function emptyResult(SimulationConfig $config): SimulationResult
    {
        $stats = [];
        foreach ($config->steps as $s => $step) {
            $stats[] = [
                'position' => $s + 1, 'name' => $step->name, 'capacity' => $step->capacity,
                'min_minutes' => $step->minMinutes, 'max_minutes' => $step->maxMinutes,
                'served' => 0, 'avg_service_minutes' => 0.0, 'avg_wait_minutes' => 0.0, 'max_wait_minutes' => 0.0,
                'avg_queue_length' => 0.0, 'max_queue_length' => 0, 'utilization' => 0.0,
                'busy_minutes' => 0.0, 'wait_total_minutes' => 0.0, 'wait_share' => 0.0,
            ];
        }

        return new SimulationResult($stats, [], [
            'cases' => 0, 'horizon_minutes' => 0.0, 'first_arrival' => 0.0, 'avg_total_minutes' => 0.0,
            'max_total_minutes' => 0.0, 'throughput_per_hour' => 0.0,
            'bottleneck' => (new BottleneckAnalyzer)->analyze($stats, [], $config),
        ]);
    }
}
