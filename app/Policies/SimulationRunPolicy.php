<?php

namespace App\Policies;

use App\Models\SimulationRun;
use App\Models\User;

class SimulationRunPolicy
{
    public function view(User $user, SimulationRun $run): bool
    {
        return $run->user_id === $user->id;
    }

    public function delete(User $user, SimulationRun $run): bool
    {
        return $this->view($user, $run);
    }

    public function whatIf(User $user, SimulationRun $run): bool
    {
        return $this->view($user, $run);
    }
}
