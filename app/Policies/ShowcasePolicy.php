<?php

namespace App\Policies;

use App\Models\PblBlock;
use App\Models\Project;
use App\Models\ProjectComment;
use App\Models\User;

class ShowcasePolicy extends Policy
{
    /** The public showcase and its comments go on after the semester. */
    protected array $openWhenClosed = ['*'];

    public function curate(User $user, Project $project): bool
    {
        return $project->pblBlock !== null && $this->curates($user, $project->pblBlock);
    }

    /** Whether the user has a moderation queue at all. */
    public function moderateAny(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->study_program_id !== null && $user->hasAnyRole(['program_coordinator', 'kaprodi'])) {
            return true;
        }

        return $user->isLecturer() && PblBlock::query()->where(fn ($q) => $q
            ->where('coordinator_id', $user->id)
            ->orWhereHas('blockLecturers', fn ($l) => $l->where('user_id', $user->id)->where('is_coordinator', true)))
            ->exists();
    }

    public function moderate(User $user, ProjectComment $comment): bool
    {
        return $comment->project !== null && $this->curate($user, $comment->project);
    }

    private function curates(User $user, PblBlock $block): bool
    {
        return $user->isAdmin() || $this->scope->coordinates($user, $block) || $this->scope->headsProgram($user, $block);
    }
}
