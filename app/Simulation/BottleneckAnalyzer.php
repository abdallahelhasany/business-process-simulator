<?php

namespace App\Simulation;

/**
 * Picks the bottleneck step and explains the choice in plain words.
 *
 * The bottleneck is the step with the highest server utilization. When two
 * steps are level, the one where cases wait longer wins, then the earlier one.
 */
final class BottleneckAnalyzer
{
    /**
     * @param  list<array<string,mixed>>  $stats
     * @param  list<array<string,mixed>>  $cases
     * @return array<string,mixed>
     */
    public function analyze(array $stats, array $cases, SimulationConfig $config): array
    {
        if ($cases === []) {
            return [
                'position' => null, 'name' => null, 'utilization' => 0.0, 'has_queue' => false, 'queue_growing' => false,
                'offered_load' => null, 'explanation' => 'No cases were simulated, so there is no bottleneck to report.',
            ];
        }

        $best = null;
        foreach ($stats as $row) {
            if ($best === null) {
                $best = $row;

                continue;
            }
            $du = $row['utilization'] - $best['utilization'];
            if ($du > 1e-9 || (abs($du) <= 1e-9 && $row['avg_wait_minutes'] > $best['avg_wait_minutes'] + 1e-9)) {
                $best = $row;
            }
        }

        $step = $config->steps[$best['position'] - 1];
        $offered = $config->arrivalsPerHour > 0
            ? ($config->arrivalsPerHour / 60) * $step->meanMinutes() / $step->capacity
            : null;
        $growing = ($offered === null || $offered >= 0.9) && $this->queueGrowing($cases, $best['position'] - 1);
        $hasQueue = $best['max_queue_length'] > 0 && $best['avg_wait_minutes'] > 0;

        return [
            'position' => $best['position'],
            'name' => $best['name'],
            'utilization' => $best['utilization'],
            'has_queue' => $hasQueue,
            'queue_growing' => $growing,
            'offered_load' => $offered,
            'explanation' => $this->explain($best, $offered, $growing, $hasQueue),
        ];
    }

    /** @param list<array<string,mixed>> $cases */
    private function queueGrowing(array $cases, int $stepIndex): bool
    {
        $n = count($cases);
        if ($n < 6) {
            return false;
        }
        $third = intdiv($n, 3);
        $avg = static function (array $slice) use ($stepIndex): float {
            $sum = 0.0;
            foreach ($slice as $case) {
                $sum += $case['parts'][$stepIndex]['wait'];
            }

            return $sum / count($slice);
        };
        $early = $avg(array_slice($cases, 0, $third));
        $late = $avg(array_slice($cases, -$third));

        return $late - $early > 0.5 && $late > $early * 1.5;
    }

    /** @param array<string,mixed> $row */
    private function explain(array $row, ?float $offered, bool $growing, bool $hasQueue): string
    {
        $servers = $row['capacity'] === 1 ? '1 server' : $row['capacity'].' servers';
        $text = sprintf('"%s" is the bottleneck: its %s %s busy %.0f%% of the time, the highest in the process.', $row['name'], $servers, $row['capacity'] === 1 ? 'was' : 'were', $row['utilization'] * 100);

        if (! $hasQueue) {
            return $text.' Cases did not queue there, so at this arrival rate the process is not constrained yet.';
        }

        $text .= sprintf(' Cases waited %.1f min on average before it (longest %.1f min), the line peaked at %d cases, and it holds %.0f%% of all waiting time in the process.',
            $row['avg_wait_minutes'], $row['max_wait_minutes'], $row['max_queue_length'], $row['wait_share'] * 100);

        if ($offered !== null) {
            $text .= $offered >= 1
                ? sprintf(' Work arrives faster than this step can clear it (offered load %.0f%% of capacity), so the line keeps growing.', $offered * 100)
                : sprintf(' Offered load is %.0f%% of capacity, so queues come from random bunching of arrivals.', $offered * 100);
        } elseif ($growing) {
            $text .= ' Every case is ready at once, so the line drains only as fast as this step can work.';
        }

        return $text;
    }
}
