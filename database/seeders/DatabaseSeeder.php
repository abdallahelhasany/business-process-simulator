<?php

namespace Database\Seeders;

use App\Actions\RunSimulation;
use App\Actions\RunWhatIf;
use App\Actions\SaveProcess;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** A demo analyst, a loan application process with a single-desk credit check, a baseline run and a what-if. */
    public function run(RunSimulation $simulate, RunWhatIf $whatIf, SaveProcess $save): void
    {
        $user = User::updateOrCreate(
            ['email' => 'demo@example.com'],
            ['name' => 'Demo Analyst', 'password' => 'password'],
        );

        $process = $save->handle($user, [
            'name' => 'Loan application',
            'description' => 'From the customer walking in to money in the account.',
            'steps' => [
                ['name' => 'Intake desk', 'capacity' => 1, 'min_minutes' => 1, 'max_minutes' => 3],
                ['name' => 'Document check', 'capacity' => 2, 'min_minutes' => 3, 'max_minutes' => 6],
                ['name' => 'Credit check', 'capacity' => 1, 'min_minutes' => 3.5, 'max_minutes' => 5.5],
                ['name' => 'Manager approval', 'capacity' => 1, 'min_minutes' => 2, 'max_minutes' => 4],
                ['name' => 'Payout', 'capacity' => 2, 'min_minutes' => 1, 'max_minutes' => 3],
            ],
        ]);

        $baseline = $simulate->handle($user, $process, 300, 15, 2026, 'Morning rush, one credit analyst');
        $whatIf->handle($user, $baseline, [3 => 2], 'Second credit analyst');
        $simulate->handle($user, $process, 300, 6, 2026, 'Quiet afternoon');
    }
}
