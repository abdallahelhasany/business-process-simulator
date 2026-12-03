<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompareRequest;
use App\Models\SimulationRun;
use App\Services\RunComparison;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CompareController extends Controller
{
    public function __invoke(CompareRequest $request, RunComparison $comparison): View
    {
        $base = SimulationRun::with(['process', 'stepStats'])->findOrFail($request->integer('base'));
        $other = SimulationRun::with(['process', 'stepStats'])->findOrFail($request->integer('other'));
        Gate::authorize('view', $base);
        Gate::authorize('view', $other);
        abort_unless($base->business_process_id === $other->business_process_id, 422, 'Only runs of the same process can be compared.');

        return view('compare', ['base' => $base, 'other' => $other, 'diff' => $comparison->compare($base, $other)]);
    }
}
