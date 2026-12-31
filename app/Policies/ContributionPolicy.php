<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

class ContributionPolicy extends Policy
{
    /** Students see their own row only; see viewAll. */
    public function viewAny(User $user, Team $team): bool
    {
        $block = $team->block;

        return $block !== null && ($this->scope->readsBlock($user, $block)
            || ($this->scope->gradesReleased($block) && $this->studentMember($user, $team)));
    }

    public function viewAll(User $user, Team $team): bool
    {
        return $team->block !== null && $this->scope->readsBlock($user, $team->block);
    }

    public function recalculate(User $user, Team $team): bool
    {
        return $this->adminOrManages($user, $team->block);
    }
}
