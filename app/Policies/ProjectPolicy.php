<?php

namespace App\Policies;

use App\Models\PblBlock;
use App\Models\Project;
use App\Models\User;
use App\Support\Access\Scope;

class ProjectPolicy extends Policy
{
    public function viewAny(User $user): bool
    {
        return $user->roles->isNotEmpty();
    }

    public function view(User $user, Project $project): bool
    {
        $block = $project->pblBlock;

        if ($block === null) {
            return false;
        }

        if ($this->scope->readsBlock($user, $block) || $this->scope->partnerOf($user, $project)) {
            return true;
        }

        return $user->isStudent() && $this->scope->isEnrolled($user, $block)
            && (in_array($project->status, Scope::APPROVED_PROJECT_STATUSES, true) || $project->proposed_by_id === $user->id);
    }

    /** Whether the user may propose anywhere at all. */
    public function create(User $user): bool
    {
        return $user->hasAnyRole(['student', 'lecturer', 'program_coordinator', 'admin']);
    }

    public function propose(User $user, PblBlock $block): bool
    {
        return $this->adminOrManages($user, $block)
            || ($user->isStudent() && $this->scope->isEnrolled($user, $block));
    }
}
