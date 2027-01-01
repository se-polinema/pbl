<?php

namespace App\Policies;

use App\Models\PblBlock;
use App\Models\User;

class TeachingEvaluationPolicy extends Policy
{
    /** The page with the questions and what one has already answered. */
    public function viewAny(User $user, PblBlock $block): bool
    {
        return $user->isStudent() && $this->scope->isEnrolled($user, $block);
    }

    public function create(User $user, PblBlock $block, ?User $lecturer = null): bool
    {
        return $user->isStudent() && $this->scope->isEnrolled($user, $block)
            && ($lecturer === null || $this->scope->isBlockLecturer($lecturer, $block));
    }
}
