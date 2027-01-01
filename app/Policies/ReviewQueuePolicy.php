<?php

namespace App\Policies;

use App\Models\User;

/** The queue lists the teams a lecturer reviews, so it is lecturers' only. */
class ReviewQueuePolicy extends Policy
{
    public function viewAny(User $user): bool
    {
        return $user->isLecturer();
    }
}
