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

    /** Without a rubric this only asks whether the user lectures in the block. */
    public function create(User $user, Team $team, ?Rubric $rubric = null): bool
    {
        $block = $team->block;

        if ($block === null) {
            return false;
        }

        if ($rubric === null) {
            return $this->scope->isBlockLecturer($user, $block);
        }

        return $rubric->pbl_block_id === $block->id && $this->scope->teachesCourse($user, $block, $rubric->course_id);
    }
}
