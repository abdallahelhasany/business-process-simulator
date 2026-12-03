<?php

namespace Tests\Unit;

use App\Simulation\SeededRandom;
use App\Simulation\SimulationConfig;
use App\Simulation\SimulationEngine;
use App\Simulation\StepDefinition;
use PHPUnit\Framework\TestCase;

class SimulationEngineTest extends TestCase
{
    private function run3(int $slowCapacity, int $seed = 42, int $cases = 300, float $rate = 20.0): \App\Simulation\SimulationResult
    {
        return (new SimulationEngine)->run(new SimulationConfig([
            new StepDefinition('Intake', 1, 3, 5),
            new StepDefinition('Review', $slowCapacity, 6, 10),
            new StepDefinition('Archive', 2, 1, 2),
        ], $cases, $rate, $seed));
    }

    public function test_seeded_random_is_reproducible_and_in_range(): void
    {
        $a = new SeededRandom(7);
        $b = new SeededRandom(7);
        for ($i = 0; $i < 100; $i++) {
            $x = $a->next();
            $this->assertSame($x, $b->next());
            $this->assertGreaterThanOrEqual(0.0, $x);
            $this->assertLessThan(1.0, $x);
        }
        $this->assertNotSame((new SeededRandom(7))->next(), (new SeededRandom(8))->next());
    }

    public function test_same_seed_gives_identical_results(): void
    {
        $this->assertEquals($this->run3(1), $this->run3(1));
        $this->assertNotEquals($this->run3(1)->summary['avg_total_minutes'], $this->run3(1, 43)->summary['avg_total_minutes']);
    }

    public function test_slow_single_server_step_is_the_bottleneck(): void
    {
        $result = $this->run3(1);
        $bottleneck = $result->summary['bottleneck'];

        $this->assertSame(2, $bottleneck['position']);
        $this->assertSame('Review', $bottleneck['name']);
        $this->assertTrue($bottleneck['has_queue']);
        $this->assertTrue($bottleneck['queue_growing']);
        $this->assertGreaterThan(1.0, $bottleneck['offered_load']);
        $this->assertGreaterThan($result->steps[0]['avg_wait_minutes'], $result->steps[1]['avg_wait_minutes']);
        $this->assertStringContainsString('Review', $bottleneck['explanation']);
        $this->assertStringContainsString('keeps growing', $bottleneck['explanation']);
    }

    public function test_more_capacity_moves_the_bottleneck_and_cuts_total_time(): void
    {
        $before = $this->run3(1);
        $after = $this->run3(6);

        $this->assertSame(2, $before->summary['bottleneck']['position']);
        $this->assertNotSame(2, $after->summary['bottleneck']['position']);
        $this->assertLessThan($before->summary['avg_total_minutes'], $after->summary['avg_total_minutes']);
        $this->assertGreaterThan($before->summary['throughput_per_hour'], $after->summary['throughput_per_hour']);
    }

    public function test_capacity_change_keeps_the_same_cases_and_service_demand(): void
    {
        $a = $this->run3(1);
        $b = $this->run3(3);
        foreach ($a->cases as $i => $case) {
            $this->assertEqualsWithDelta($case['arrived_at'], $b->cases[$i]['arrived_at'], 1e-9);
            $this->assertEqualsWithDelta($case['parts'][1]['service'], $b->cases[$i]['parts'][1]['service'], 1e-9);
        }
    }

    public function test_utilization_and_wait_maths_for_one_server(): void
    {
        // Three cases ready at t=0, one server, 10 minutes each: finish at 10, 20, 30.
        $r = (new SimulationEngine)->run(new SimulationConfig([new StepDefinition('Desk', 1, 10, 10)], 3, 0, 1));
        $s = $r->steps[0];

        $this->assertEqualsWithDelta(30.0, $r->summary['horizon_minutes'], 1e-9);
        $this->assertEqualsWithDelta(1.0, $s['utilization'], 1e-9);
        $this->assertEqualsWithDelta(10.0, $s['avg_wait_minutes'], 1e-9);
        $this->assertEqualsWithDelta(20.0, $s['max_wait_minutes'], 1e-9);
        $this->assertSame(2, $s['max_queue_length']);
        $this->assertEqualsWithDelta(1.0, $s['avg_queue_length'], 1e-9);
        $this->assertEqualsWithDelta(10.0, $s['avg_service_minutes'], 1e-9);
        $this->assertEqualsWithDelta(20.0, $r->summary['avg_total_minutes'], 1e-9);
        $this->assertEqualsWithDelta(6.0, $r->summary['throughput_per_hour'], 1e-9);
    }

    public function test_utilization_with_two_servers(): void
    {
        // Finish at 10, 10, 20. Busy 30 of 2 servers x 20 minutes.
        $r = (new SimulationEngine)->run(new SimulationConfig([new StepDefinition('Desk', 2, 10, 10)], 3, 0, 1));
        $s = $r->steps[0];

        $this->assertEqualsWithDelta(0.75, $s['utilization'], 1e-9);
        $this->assertEqualsWithDelta(10 / 3, $s['avg_wait_minutes'], 1e-9);
        $this->assertSame(1, $s['max_queue_length']);
    }

    public function test_light_load_has_no_queue_and_says_so(): void
    {
        $r = (new SimulationEngine)->run(new SimulationConfig([new StepDefinition('Desk', 5, 1, 1)], 20, 1, 3));
        $this->assertFalse($r->summary['bottleneck']['has_queue']);
        $this->assertStringContainsString('not constrained', $r->summary['bottleneck']['explanation']);
        $this->assertEqualsWithDelta(0.0, $r->steps[0]['avg_wait_minutes'], 1e-9);
    }

    public function test_zero_cases_do_not_divide_by_zero(): void
    {
        $r = (new SimulationEngine)->run(new SimulationConfig([new StepDefinition('A', 1, 1, 2)], 0, 10, 5));
        $this->assertSame([], $r->cases);
        $this->assertSame(0.0, $r->summary['throughput_per_hour']);
        $this->assertSame(0.0, $r->summary['avg_total_minutes']);
        $this->assertSame(0.0, $r->steps[0]['utilization']);
        $this->assertNull($r->summary['bottleneck']['position']);
    }

    public function test_zero_arrival_rate_means_a_batch_at_time_zero_without_errors(): void
    {
        $r = (new SimulationEngine)->run(new SimulationConfig([new StepDefinition('A', 2, 2, 4)], 10, 0, 5));
        foreach ($r->cases as $case) {
            $this->assertSame(0.0, $case['arrived_at']);
        }
        $this->assertNull($r->summary['bottleneck']['offered_load']);
    }

    public function test_zero_length_service_never_divides_by_zero(): void
    {
        $r = (new SimulationEngine)->run(new SimulationConfig([new StepDefinition('Instant', 1, 0, 0)], 5, 0, 1));
        $this->assertSame(0.0, $r->summary['horizon_minutes']);
        $this->assertSame(0.0, $r->steps[0]['utilization']);
        $this->assertSame(0.0, $r->summary['throughput_per_hour']);
    }

    public function test_case_timeline_parts_sum_to_total_time(): void
    {
        $r = $this->run3(2, 9, 80, 30);
        foreach ($r->cases as $case) {
            $parts = array_sum(array_column($case['parts'], 'wait')) + array_sum(array_column($case['parts'], 'service'));
            $this->assertEqualsWithDelta($case['total_minutes'], $parts, 1e-6);
            $this->assertEqualsWithDelta($case['finished_at'] - $case['arrived_at'], $case['total_minutes'], 1e-9);
            $previousEnd = $case['arrived_at'];
            foreach ($case['parts'] as $part) {
                $this->assertEqualsWithDelta($previousEnd, $part['arrived'], 1e-9);
                $previousEnd = $part['finished'];
            }
        }
    }

    public function test_servers_never_overlap_beyond_capacity(): void
    {
        $r = $this->run3(2, 11, 120, 40);
        $events = [];
        foreach ($r->cases as $case) {
            $p = $case['parts'][1];
            $events[] = [$p['started'], 1];
            $events[] = [$p['finished'], -1];
        }
        usort($events, fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
        $busy = 0;
        foreach ($events as [, $d]) {
            $busy += $d;
            $this->assertLessThanOrEqual(2, $busy);
        }
    }
}
