<?php

namespace App\Policies;

use App\Models\Milestone;
use App\Models\Team;
use App\Models\User;

class MilestonePolicy extends Policy
{
    public function view(User $user, Milestone $milestone): bool
    {
        $block = $milestone->pblBlock;

        return $block !== null && ($this->scope->readsBlock($user, $block)
            || ($user->isStudent() && $this->scope->isEnrolled($user, $block)));
    }

    public function open(User $user, Milestone $milestone): bool
    {
        return $milestone->pblBlock !== null && $this->scope->coordinates($user, $milestone->pblBlock);
    }

    public function close(User $user, Milestone $milestone): bool
    {
        return $this->open($user, $milestone);
    }

    public function addFeedback(User $user, Milestone $milestone): bool
    {
        return $this->adminOrManages($user, $milestone->pblBlock);
    }

    /** A checklist is ticked by a student for their own team in the milestone's block. */
    public function toggleChecklist(User $user, Milestone $milestone): bool
    {
        return $user->isStudent() && Team::where('pbl_block_id', $milestone->pbl_block_id)
            ->whereHas('members', fn ($m) => $m->where('user_id', $user->id))
            ->exists();
    }
}
