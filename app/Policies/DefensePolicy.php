<?php

namespace App\Policies;

use App\Models\Defense;
use App\Models\Milestone;
use App\Models\Team;
use App\Models\User;

class DefensePolicy extends Policy
{
    protected array $openWhenClosed = ['view', 'viewPanel'];

    public function view(User $user, Team $team, Milestone $milestone): bool
    {
        if ($this->teamOrReader($user, $team)) {
            return true;
        }

        // A panelist from outside the block has to reach the page to score.
        $defense = $team->defenses()->where('milestone_id', $milestone->id)->first();

        return $defense !== null && $this->onPanel($user, $defense);
    }

    /** Who sees each panelist's score, note and name. */
    public function viewPanel(User $user, Team $team): bool
    {
        return ! $this->studentMember($user, $team);
    }

    public function schedule(User $user, Team $team): bool
    {
        return $team->block !== null && ($user->isAdmin() || $this->scope->coordinates($user, $team->block));
    }

    public function score(User $user, Defense $defense): bool
    {
        return $this->onPanel($user, $defense);
    }

    public function verdict(User $user, Defense $defense): bool
    {
        $block = $defense->team?->block;

        return $block !== null && $this->scope->isBlockCoordinator($user, $block);
    }

    private function onPanel(User $user, Defense $defense): bool
    {
        return $user->hasAnyRole(['lecturer', 'program_coordinator', 'kaprodi'])
            && in_array($user->id, $defense->panel_user_ids ?? [], true);
    }
}
