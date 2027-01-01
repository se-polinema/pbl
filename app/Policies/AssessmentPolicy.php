<?php

namespace App\Policies;

use App\Models\Rubric;
use App\Models\Team;
use App\Models\User;

class AssessmentPolicy extends Policy
{
    public function viewAny(User $user, Team $team): bool
    {
        $block = $team->block;

        return $block !== null && ($this->scope->readsBlock($user, $block)
            || ($this->scope->gradesReleased($block) && $this->studentMember($user, $team)));
    }

    /** Without a rubric this only asks whether the user lectures the team's class. */
    public function create(User $user, Team $team, ?Rubric $rubric = null): bool
    {
        if ($rubric === null) {
            return $this->scope->teachesTeam($user, $team);
        }

        return $rubric->pbl_block_id === $team->pbl_block_id && $this->scope->teachesTeam($user, $team, $rubric->course_id);
    }
}
