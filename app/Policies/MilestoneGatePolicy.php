<?php

namespace App\Policies;

use App\Models\MilestoneGate;
use App\Models\User;

class MilestoneGatePolicy extends Policy
{
    public function decide(User $user, MilestoneGate $gate): bool
    {
        return $gate->team !== null && $this->scope->decidesGates($user, $gate->team);
    }
}
