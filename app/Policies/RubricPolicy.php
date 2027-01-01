<?php

namespace App\Policies;

use App\Models\PblBlock;
use App\Models\Rubric;
use App\Models\User;

class RubricPolicy extends Policy
{
    public function viewAny(User $user, PblBlock $block): bool
    {
        return $this->scope->readsBlock($user, $block)
            || ($user->isStudent() && $this->scope->isEnrolled($user, $block));
    }

    /** Students see a rubric once it is published (active). */
    public function view(User $user, Rubric $rubric): bool
    {
        $block = $rubric->block;

        return $block !== null && ($this->scope->readsBlock($user, $block)
            || ($rubric->is_active && $user->isStudent() && $this->scope->isEnrolled($user, $block)));
    }

    public function create(User $user, PblBlock $block, ?string $courseId = null): bool
    {
        return $this->scope->coordinates($user, $block)
            || ($courseId !== null && $this->scope->teachesCourse($user, $block, $courseId));
    }

    public function update(User $user, Rubric $rubric): bool
    {
        return $rubric->block !== null && $this->create($user, $rubric->block, $rubric->course_id);
    }
}
