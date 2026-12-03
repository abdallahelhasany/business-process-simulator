<?php

namespace App\Http\Controllers;

use App\Models\SimulationRun;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $runs = SimulationRun::with('process')->where('user_id', $user->id)->latest('id')->paginate(15);

        return view('dashboard', [
            'runs' => $runs,
            'processes' => $user->processes()->withCount(['steps', 'runs'])->latest('id')->get(),
            'totals' => [
                'processes' => $user->processes()->count(),
                'runs' => SimulationRun::where('user_id', $user->id)->count(),
                'cases' => (int) SimulationRun::where('user_id', $user->id)->sum('completed_cases'),
            ],
        ]);
    }
}
