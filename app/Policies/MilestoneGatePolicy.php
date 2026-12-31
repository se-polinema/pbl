<?php

namespace App\Policies;

use App\Models\MilestoneGate;
use App\Models\User;

class MilestoneGatePolicy extends Policy
{
    public function decide(User $user, MilestoneGate $gate): bool
    {
        $block = $gate->milestone?->pblBlock;

        return $block !== null && $this->scope->manages($user, $block);
    }
}
