<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

class ContributionPolicy extends Policy
{
    protected array $openWhenClosed = ['viewAny', 'viewAll'];

    /** Students see their own row only; see viewAll. */
    public function viewAny(User $user, Team $team): bool
    {
        $block = $team->block;

        return $block !== null && ($this->viewAll($user, $team)
            || ($this->scope->gradesReleased($block) && $this->studentMember($user, $team)));
    }

    /**
     * Individual results of every member. Program coordinator, kaprodi and kajur
     * do not see them (PRD-16, OVS-2).
     */
    public function viewAll(User $user, Team $team): bool
    {
        return $team->block !== null && ($user->isAdmin() || $this->scope->teachesTeam($user, $team));
    }

    public function recalculate(User $user, Team $team): bool
    {
        return $this->viewAll($user, $team);
    }
}
