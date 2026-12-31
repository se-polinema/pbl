<?php

namespace App\Policies;

use App\Models\PblBlock;
use App\Models\Team;
use App\Models\User;
use App\Support\Access\Scope;

/**
 * Base of all policies. There is no Gate::before bypass: admin gets only what a
 * policy method grants explicitly, and no academic decision or personal
 * submission grants it (AUTH-15).
 */
abstract class Policy
{
    public function __construct(protected Scope $scope) {}

    /** Admin, coordinator of the block, or lecturer of the block. */
    protected function adminOrManages(User $user, ?PblBlock $block): bool
    {
        return $block !== null && ($user->isAdmin() || $this->scope->manages($user, $block));
    }

    /** A lecturer of the block, its coordinator lecturer included. */
    protected function teaches(User $user, ?PblBlock $block): bool
    {
        return $block !== null && $this->scope->teaches($user, $block);
    }

    /** A student acting on their own team. */
    protected function studentMember(User $user, Team $team): bool
    {
        return $user->isStudent() && $this->scope->isTeamMember($user, $team);
    }

    /** The team itself and everyone who reads the team's block. */
    protected function teamOrReader(User $user, ?Team $team): bool
    {
        return $team !== null && $team->block !== null
            && ($this->studentMember($user, $team) || $this->scope->readsBlock($user, $team->block));
    }
}
