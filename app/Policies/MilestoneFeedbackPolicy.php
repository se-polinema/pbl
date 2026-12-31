<?php

namespace App\Policies;

use App\Models\MilestoneFeedback;
use App\Models\User;

class MilestoneFeedbackPolicy extends Policy
{
    /** Acknowledging and resolving belong to the team the feedback is for. */
    public function respond(User $user, MilestoneFeedback $feedback): bool
    {
        return $feedback->team !== null && $this->studentMember($user, $feedback->team);
    }
}
