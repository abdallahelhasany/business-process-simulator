<?php

namespace App\Http\Controllers;

use App\Actions\SaveProcess;
use App\Http\Requests\ProcessRequest;
use App\Models\BusinessProcess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProcessController extends Controller
{
    public function index(Request $request): View
    {
        return view('processes.index', [
            'processes' => $request->user()->processes()->with('steps')->withCount('runs')->latest('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('processes.form', ['process' => null]);
    }

    public function store(ProcessRequest $request, SaveProcess $save): RedirectResponse
    {
        $process = $save->handle($request->user(), $request->validated());

        return redirect()->route('processes.show', $process)->with('status', 'Process saved.');
    }

    public function show(BusinessProcess $process): View
    {
        $this->authorize('view', $process);
        $process->load('steps');

        return view('processes.show', [
            'process' => $process,
            'runs' => $process->runs()->get(),
        ]);
    }

    public function edit(BusinessProcess $process): View
    {
        $this->authorize('update', $process);

        return view('processes.form', ['process' => $process->load('steps')]);
    }

    public function update(ProcessRequest $request, BusinessProcess $process, SaveProcess $save): RedirectResponse
    {
        $save->handle($request->user(), $request->validated(), $process);

        return redirect()->route('processes.show', $process)->with('status', 'Process updated. Earlier runs keep the steps they were run with.');
    }

    public function destroy(BusinessProcess $process): RedirectResponse
    {
        $this->authorize('delete', $process);
        $process->delete();

        return redirect()->route('processes.index')->with('status', 'Process deleted with its runs.');
    }
}
