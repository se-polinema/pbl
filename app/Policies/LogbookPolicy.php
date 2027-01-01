<?php

namespace App\Policies;

use App\Models\Logbook;
use App\Models\LogbookReview;
use App\Models\Team;
use App\Models\User;

/**
 * Logbook text is for its author and the lecturers of the team's class only
 * (PRD-16, OVS-1). Who coordinates the block acts on weeks without reading them.
 */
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

    /**
     * Only lecturers of the team's class; a program coordinator reviews only as
     * one of them. Never one's own week, and never a student (LOG-29).
     */
    public function review(User $user, Logbook $logbook): bool
    {
        return $logbook->user_id !== $user->id && $logbook->team !== null
            && $this->scope->teachesTeam($user, $logbook->team);
    }

    /** Nobody edits another person's review (LOG-26). */
    public function amend(User $user, Logbook $logbook, LogbookReview $review): bool
    {
        return $review->reviewer_id === $user->id && $this->review($user, $logbook);
    }

    /** The author of a revision request, or who coordinates the block (LOG-28). */
    public function resolve(User $user, Logbook $logbook, LogbookReview $review): bool
    {
        return $this->amend($user, $logbook, $review)
            || ($logbook->team?->block !== null && $this->scope->coordinates($user, $logbook->team->block));
    }

    /** Reopening a week is the coordinator's, without reading it (LOG-17). */
    public function reopen(User $user, Team $team): bool
    {
        return $team->block !== null && $this->scope->coordinates($user, $team->block);
    }
}
