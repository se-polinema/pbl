<?php

namespace App\Policies;

use App\Models\PblBlock;
use App\Models\User;

class TeachingEvaluationPolicy extends Policy
{
    public function create(User $user, PblBlock $block, ?User $lecturer = null): bool
    {
        return $user->isStudent() && $this->scope->isEnrolled($user, $block)
            && ($lecturer === null || $this->scope->isBlockLecturer($lecturer, $block));
    }
}
