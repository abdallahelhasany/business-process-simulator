<?php

namespace App\Http\Controllers;

use App\Actions\RunSimulation;
use App\Actions\RunWhatIf;
use App\Http\Requests\RunRequest;
use App\Http\Requests\WhatIfRequest;
use App\Models\BusinessProcess;
use App\Models\SimulationRun;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RunController extends Controller
{
    public function store(RunRequest $request, BusinessProcess $process, RunSimulation $simulate): RedirectResponse
    {
        $data = $request->validated();
        $run = $simulate->handle(
            $request->user(),
            $process,
            (int) $data['case_count'],
            (float) $data['arrivals_per_hour'],
            isset($data['seed']) ? (int) $data['seed'] : null,
            $data['name'] ?? null,
        );

        return redirect()->route('runs.show', $run);
    }

    public function show(SimulationRun $run): View
    {
        $this->authorize('view', $run);
        $run->load(['process', 'stepStats', 'baseline']);

        return view('runs.show', [
            'run' => $run,
            'cases' => $run->cases()->paginate(15),
            'slowest' => $run->cases()->reorder('total_minutes', 'desc')->limit(1)->first(),
            'whatIfs' => $run->whatIfs()->latest('id')->get(),
        ]);
    }

    public function whatIf(WhatIfRequest $request, SimulationRun $run, RunWhatIf $whatIf): RedirectResponse
    {
        $capacities = array_map('intval', $request->validated('capacities'));
        $new = $whatIf->handle($request->user(), $run, $capacities);

        return redirect()->route('compare', ['base' => $run->id, 'other' => $new->id]);
    }

    public function destroy(SimulationRun $run): RedirectResponse
    {
        $this->authorize('delete', $run);
        $process = $run->business_process_id;
        $run->delete();

        return redirect()->route('processes.show', $process)->with('status', 'Run deleted.');
    }
}
