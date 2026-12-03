<?php

namespace Tests\Feature;

use App\Actions\RunSimulation;
use App\Actions\RunWhatIf;
use App\Actions\SaveProcess;
use App\Models\BusinessProcess;
use App\Models\RunCase;
use App\Models\SimulationRun;
use App\Models\User;
use App\Services\RunComparison;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SimulatorTest extends TestCase
{
    use RefreshDatabase;

    private function process(User $user): BusinessProcess
    {
        return app(SaveProcess::class)->handle($user, [
            'name' => 'Claims',
            'steps' => [
                ['name' => 'Intake', 'capacity' => 1, 'min_minutes' => 3, 'max_minutes' => 5],
                ['name' => 'Review', 'capacity' => 1, 'min_minutes' => 6, 'max_minutes' => 10],
                ['name' => 'Archive', 'capacity' => 2, 'min_minutes' => 1, 'max_minutes' => 2],
            ],
        ]);
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Test process',
            'description' => 'Two steps',
            'steps' => [
                ['name' => 'Desk', 'capacity' => 1, 'min_minutes' => 2, 'max_minutes' => 4],
                ['name' => 'Check', 'capacity' => 2, 'min_minutes' => 3, 'max_minutes' => 6],
            ],
        ], $override);
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/processes')->assertRedirect('/login');
    }

    public function test_login_and_logout(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass']);
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', ['email' => 'x@example.com', 'password' => 'nope']);
        }
        $this->post('/login', ['email' => 'x@example.com', 'password' => 'nope'])->assertStatus(429);
    }

    public function test_process_is_created_with_ordered_steps(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/processes', $this->payload())->assertRedirect();

        $process = BusinessProcess::first();
        $this->assertSame(['Desk', 'Check'], $process->steps->pluck('name')->all());
        $this->assertSame([1, 2], $process->steps->pluck('position')->all());
        $this->assertSame(2, $process->steps[1]->capacity);
    }

    public function test_process_validation_rejects_bad_steps(): void
    {
        $user = User::factory()->create();
        $bad = fn (array $step) => $this->payload(['steps' => [array_merge(['name' => 'S', 'capacity' => 1, 'min_minutes' => 1, 'max_minutes' => 2], $step)]]);

        $this->actingAs($user)->post('/processes', $bad(['max_minutes' => 1, 'min_minutes' => 5]))->assertSessionHasErrors('steps.0.max_minutes');
        $this->actingAs($user)->post('/processes', $bad(['capacity' => 0]))->assertSessionHasErrors('steps.0.capacity');
        $this->actingAs($user)->post('/processes', $bad(['name' => '']))->assertSessionHasErrors('steps.0.name');
        $this->actingAs($user)->post('/processes', $bad(['min_minutes' => -1]))->assertSessionHasErrors('steps.0.min_minutes');
        $this->actingAs($user)->post('/processes', $this->payload(['steps' => []]))->assertSessionHasErrors('steps');
        $this->assertSame(0, BusinessProcess::count());
    }

    public function test_run_saves_seed_parameters_and_results(): void
    {
        $user = User::factory()->create();
        $process = $this->process($user);

        $this->actingAs($user)->post("/processes/{$process->id}/runs", ['case_count' => 50, 'arrivals_per_hour' => 15, 'seed' => 99])->assertRedirect();

        $run = SimulationRun::first();
        $this->assertSame(99, $run->seed);
        $this->assertSame(50, $run->case_count);
        $this->assertSame(15.0, $run->arrivals_per_hour);
        $this->assertCount(3, $run->stepStats);
        $this->assertSame(50, $run->cases()->count());
        $this->assertSame('Review', $run->bottleneck_name);
    }

    public function test_blank_seed_is_generated_and_stored(): void
    {
        $user = User::factory()->create();
        $process = $this->process($user);
        $this->actingAs($user)->post("/processes/{$process->id}/runs", ['case_count' => 10, 'arrivals_per_hour' => 10]);

        $this->assertGreaterThan(0, SimulationRun::first()->seed);
    }

    public function test_same_seed_reproduces_identical_saved_results(): void
    {
        $user = User::factory()->create();
        $process = $this->process($user);
        $simulate = app(RunSimulation::class);

        $a = $simulate->handle($user, $process, 120, 14, 5);
        $b = $simulate->handle($user, $process, 120, 14, 5);
        $c = $simulate->handle($user, $process, 120, 14, 6);

        $this->assertEquals($a->avg_total_minutes, $b->avg_total_minutes);
        $this->assertEquals($a->bottleneck_explanation, $b->bottleneck_explanation);
        $this->assertEquals($a->stepStats->pluck('avg_wait_minutes'), $b->stepStats->pluck('avg_wait_minutes'));
        $this->assertEquals($a->cases->pluck('total_minutes'), $b->cases->pluck('total_minutes'));
        $this->assertNotEquals($a->avg_total_minutes, $c->avg_total_minutes);
    }

    public function test_run_validation(): void
    {
        $user = User::factory()->create();
        $process = $this->process($user);
        $post = fn (array $d) => $this->actingAs($user)->post("/processes/{$process->id}/runs", $d);

        $post(['case_count' => 0, 'arrivals_per_hour' => 10])->assertSessionHasErrors('case_count');
        $post(['case_count' => 5000, 'arrivals_per_hour' => 10])->assertSessionHasErrors('case_count');
        $post(['case_count' => 10, 'arrivals_per_hour' => 0])->assertSessionHasErrors('arrivals_per_hour');
        $post(['case_count' => 10, 'arrivals_per_hour' => 10, 'seed' => -3])->assertSessionHasErrors('seed');
        $this->assertSame(0, SimulationRun::count());
    }

    public function test_action_handles_zero_cases_without_errors(): void
    {
        $user = User::factory()->create();
        $run = app(RunSimulation::class)->handle($user, $this->process($user), 0, 10, 1);

        $this->assertSame(0, $run->cases()->count());
        $this->assertSame(0.0, $run->throughput_per_hour);
        $this->assertNull($run->bottleneck_position);
        $this->actingAs($user)->get("/runs/{$run->id}")->assertOk()->assertSee('No cases in this run');
    }

    public function test_saved_case_timeline_parts_sum_to_total(): void
    {
        $user = User::factory()->create();
        $run = app(RunSimulation::class)->handle($user, $this->process($user), 60, 25, 8);

        $this->assertSame(60, RunCase::count());
        foreach ($run->cases as $case) {
            $parts = collect($case->parts);
            $this->assertEqualsWithDelta($case->total_minutes, $parts->sum('wait') + $parts->sum('service'), 0.01);
            $this->assertEqualsWithDelta($case->wait_minutes + $case->service_minutes, $case->total_minutes, 0.01);
        }
    }

    public function test_run_page_shows_the_bottleneck_callout_and_step_stats(): void
    {
        $user = User::factory()->create();
        $run = app(RunSimulation::class)->handle($user, $this->process($user), 200, 20, 3);

        $this->actingAs($user)->get("/runs/{$run->id}")
            ->assertOk()
            ->assertSee('Bottleneck found')
            ->assertSee('&quot;Review&quot; is the bottleneck', false)
            ->assertSee('Avg wait before')
            ->assertSee('Case 1');
    }

    public function test_what_if_keeps_inputs_and_moves_the_bottleneck(): void
    {
        $user = User::factory()->create();
        $baseline = app(RunSimulation::class)->handle($user, $this->process($user), 200, 20, 3);

        $this->actingAs($user)->post("/runs/{$baseline->id}/what-if", ['capacities' => [1 => 1, 2 => 6, 3 => 2]])
            ->assertRedirect();

        $new = SimulationRun::latest('id')->first();
        $this->assertSame($baseline->id, $new->baseline_run_id);
        $this->assertSame($baseline->seed, $new->seed);
        $this->assertSame($baseline->case_count, $new->case_count);
        $this->assertSame(6, $new->stepStats->firstWhere('position', 2)->capacity);
        $this->assertSame('Intake', $new->bottleneck_name);
        $this->assertLessThan($baseline->avg_total_minutes, $new->avg_total_minutes);
        $this->assertGreaterThan($baseline->throughput_per_hour, $new->throughput_per_hour);
        $this->assertStringContainsString('Review 1 to 6', $new->name);
    }

    public function test_what_if_changes_nothing_but_capacity(): void
    {
        $user = User::factory()->create();
        $baseline = app(RunSimulation::class)->handle($user, $this->process($user), 80, 20, 3);
        $new = app(RunWhatIf::class)->handle($user, $baseline, [2 => 3]);

        foreach ($baseline->cases as $i => $case) {
            $other = $new->cases[$i];
            $this->assertEqualsWithDelta($case->arrived_at, $other->arrived_at, 0.001);
            $this->assertEqualsWithDelta($case->parts[1]['service'], $other->parts[1]['service'], 0.0001);
        }
        $this->assertEquals($baseline->stepStats->pluck('min_minutes'), $new->stepStats->pluck('min_minutes'));
    }

    public function test_what_if_requires_a_real_change_and_known_steps(): void
    {
        $user = User::factory()->create();
        $baseline = app(RunSimulation::class)->handle($user, $this->process($user), 30, 20, 3);

        $this->actingAs($user)->post("/runs/{$baseline->id}/what-if", ['capacities' => [1 => 1, 2 => 1, 3 => 2]])->assertSessionHasErrors('capacities');
        $this->actingAs($user)->post("/runs/{$baseline->id}/what-if", ['capacities' => [9 => 2]])->assertSessionHasErrors('capacities');
        $this->actingAs($user)->post("/runs/{$baseline->id}/what-if", ['capacities' => [2 => 0]])->assertSessionHasErrors('capacities.2');
        $this->assertSame(1, SimulationRun::count());
    }

    public function test_comparison_is_a_database_query_with_deltas(): void
    {
        $user = User::factory()->create();
        $baseline = app(RunSimulation::class)->handle($user, $this->process($user), 200, 20, 3);
        $new = app(RunWhatIf::class)->handle($user, $baseline, [2 => 6]);

        DB::enableQueryLog();
        $diff = app(RunComparison::class)->compare($baseline, $new);
        $queries = collect(DB::getQueryLog())->pluck('query')->implode(' ');

        $this->assertStringContainsString('run_step_stats', $queries);
        $this->assertTrue($diff['bottleneck_moved']);
        $this->assertStringContainsString('moved from "Review" to "Intake"', $diff['bottleneck_summary']);
        $this->assertLessThan(0, $diff['avg_total']['change']);
        $this->assertGreaterThan(0, $diff['throughput']['change']);
        $this->assertTrue($diff['same_inputs']);
        $this->assertSame(1, $diff['steps'][1]['base_capacity']);
        $this->assertSame(6, $diff['steps'][1]['other_capacity']);
    }

    public function test_comparison_reports_when_the_bottleneck_did_not_move(): void
    {
        $user = User::factory()->create();
        $baseline = app(RunSimulation::class)->handle($user, $this->process($user), 200, 20, 3);
        $new = app(RunWhatIf::class)->handle($user, $baseline, [3 => 3]);

        $diff = app(RunComparison::class)->compare($baseline, $new);
        $this->assertFalse($diff['bottleneck_moved']);
        $this->assertStringContainsString('did not move', $diff['bottleneck_summary']);
    }

    public function test_compare_page_shows_both_runs_side_by_side(): void
    {
        $user = User::factory()->create();
        $baseline = app(RunSimulation::class)->handle($user, $this->process($user), 200, 20, 3);
        $new = app(RunWhatIf::class)->handle($user, $baseline, [2 => 6]);

        $this->actingAs($user)->get("/compare?base={$baseline->id}&other={$new->id}")
            ->assertOk()
            ->assertSee('Bottleneck moved')
            ->assertSee('baseline bottleneck')
            ->assertSee('new bottleneck')
            ->assertSee('Throughput per hour');
    }

    public function test_compare_warns_when_inputs_differ_and_rejects_same_run(): void
    {
        $user = User::factory()->create();
        $process = $this->process($user);
        $a = app(RunSimulation::class)->handle($user, $process, 50, 20, 1);
        $b = app(RunSimulation::class)->handle($user, $process, 50, 20, 2);

        $this->actingAs($user)->get("/compare?base={$a->id}&other={$b->id}")->assertOk()->assertSee('different seeds');
        $this->actingAs($user)->get("/compare?base={$a->id}&other={$a->id}")->assertSessionHasErrors('other');
    }

    public function test_other_users_cannot_see_or_change_anything(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $process = $this->process($owner);
        $run = app(RunSimulation::class)->handle($owner, $process, 20, 10, 1);
        $mine = app(RunSimulation::class)->handle($stranger, $this->process($stranger), 20, 10, 1);

        $this->actingAs($stranger);
        $this->get("/processes/{$process->id}")->assertForbidden();
        $this->get("/processes/{$process->id}/edit")->assertForbidden();
        $this->put("/processes/{$process->id}", $this->payload())->assertForbidden();
        $this->delete("/processes/{$process->id}")->assertForbidden();
        $this->post("/processes/{$process->id}/runs", ['case_count' => 5, 'arrivals_per_hour' => 5])->assertForbidden();
        $this->get("/runs/{$run->id}")->assertForbidden();
        $this->post("/runs/{$run->id}/what-if", ['capacities' => [1 => 3]])->assertForbidden();
        $this->delete("/runs/{$run->id}")->assertForbidden();
        $this->get("/compare?base={$run->id}&other={$mine->id}")->assertForbidden();
        $this->assertSame(1, BusinessProcess::where('user_id', $owner->id)->count());
    }

    public function test_dashboard_lists_runs_with_headline_numbers(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        app(RunSimulation::class)->handle($user, $this->process($user), 40, 20, 3, 'My busy day');
        app(RunSimulation::class)->handle($other, $this->process($other), 40, 20, 3, 'Not mine');

        $this->actingAs($user)->get('/dashboard')->assertOk()
            ->assertSee('My busy day')
            ->assertDontSee('Not mine')
            ->assertSee('Review');
    }

    public function test_editing_a_process_keeps_past_runs_intact(): void
    {
        $user = User::factory()->create();
        $process = $this->process($user);
        $run = app(RunSimulation::class)->handle($user, $process, 40, 20, 3);

        $this->actingAs($user)->put("/processes/{$process->id}", $this->payload())->assertRedirect();

        $this->assertSame(['Desk', 'Check'], $process->fresh()->steps->pluck('name')->all());
        $this->assertSame(['Intake', 'Review', 'Archive'], $run->fresh()->stepStats->pluck('name')->all());
    }

    public function test_deleting_a_run_and_a_process_cleans_up(): void
    {
        $user = User::factory()->create();
        $process = $this->process($user);
        $run = app(RunSimulation::class)->handle($user, $process, 20, 20, 3);

        $this->actingAs($user)->delete("/runs/{$run->id}")->assertRedirect();
        $this->assertSame(0, SimulationRun::count());
        $this->assertSame(0, RunCase::count());

        app(RunSimulation::class)->handle($user, $process, 20, 20, 3);
        $this->delete("/processes/{$process->id}")->assertRedirect('/processes');
        $this->assertSame(0, SimulationRun::count());
        $this->assertSame(0, DB::table('process_steps')->count());
    }

    public function test_themed_error_page_and_footer_credit(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/processes/9999')->assertNotFound()->assertSee('Page not found')->assertSee('Abdallah Elhasany | عبدالله الحسني');
    }
}
