<?php

namespace App\Policies;

use App\Models\Logbook;
use App\Models\Team;
use App\Models\User;

class LogbookPolicy extends Policy
{
    public function viewAny(User $user, Team $team): bool
    {
        return $this->teamOrReader($user, $team);
    }

    /** Entries of other members, as opposed to their weekly status. */
    public function viewAll(User $user, Team $team): bool
    {
        return $team->block !== null && $this->scope->readsBlock($user, $team->block);
    }

    public function create(User $user, Team $team): bool
    {
        return $this->studentMember($user, $team);
    }

    public function update(User $user, Logbook $logbook): bool
    {
        return $logbook->user_id === $user->id && $logbook->team !== null
            && $this->studentMember($user, $logbook->team);
    }

    /** Only lecturers of the block; a coordinator reviews only as one of them. */
    public function review(User $user, Logbook $logbook): bool
    {
        $block = $logbook->team?->block;

        return $block !== null && $this->scope->isBlockLecturer($user, $block);
    }
}
