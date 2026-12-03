<?php

namespace App\Policies;

use App\Models\BusinessProcess;
use App\Models\User;

class BusinessProcessPolicy
{
    public function view(User $user, BusinessProcess $process): bool
    {
        return $process->user_id === $user->id;
    }

    public function update(User $user, BusinessProcess $process): bool
    {
        return $this->view($user, $process);
    }

    public function delete(User $user, BusinessProcess $process): bool
    {
        return $this->view($user, $process);
    }

    public function run(User $user, BusinessProcess $process): bool
    {
        return $this->view($user, $process);
    }
}
