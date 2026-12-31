<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

class ExpoPolicy extends Policy
{
    public function viewAny(User $user, Team $team): bool
    {
        return $this->teamOrReader($user, $team);
    }

    /** Visitors: staff reading the block, and enrolled students of other teams. */
    public function feedback(User $user, Team $team): bool
    {
        $block = $team->block;

        if ($block === null) {
            return false;
        }

        return $this->scope->readsBlock($user, $block)
            || ($user->isStudent() && $this->scope->isEnrolled($user, $block) && ! $this->scope->isTeamMember($user, $team));
    }

    public function industryFeedback(User $user, Team $team): bool
    {
        return $team->block !== null && ($user->isAdmin() || $this->scope->coordinates($user, $team->block));
    }
}
