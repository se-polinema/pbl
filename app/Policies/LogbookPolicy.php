<?php

namespace App\Policies;

use App\Models\Logbook;
use App\Models\Team;
use App\Models\User;

/** Logbook text is for its author and the lecturers of the team's class only (PRD-16, OVS-1). */
class LogbookPolicy extends Policy
{
    protected array $openWhenClosed = ['viewAny', 'viewAll'];

    public function viewAny(User $user, Team $team): bool
    {
        return $this->studentMember($user, $team) || $this->scope->teachesTeam($user, $team);
    }

    /** Entries of other members, as opposed to their weekly status. */
    public function viewAll(User $user, Team $team): bool
    {
        return $this->scope->teachesTeam($user, $team);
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

    /** Only lecturers of the team's class; a program coordinator reviews only as one of them. */
    public function review(User $user, Logbook $logbook): bool
    {
        return $logbook->team !== null && $this->scope->teachesTeam($user, $logbook->team);
    }
}
