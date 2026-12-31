<?php

namespace App\Policies;

use App\Models\Consultation;
use App\Models\Team;
use App\Models\User;

class ConsultationPolicy extends Policy
{
    public function viewAny(User $user, Team $team): bool
    {
        return $this->teamOrReader($user, $team);
    }

    /** Students request, lecturers and coordinators schedule. */
    public function create(User $user, Team $team): bool
    {
        return $this->studentMember($user, $team) || $this->adminOrManages($user, $team->block);
    }

    public function hold(User $user, Consultation $consultation): bool
    {
        $block = $consultation->team?->block;

        if ($block === null) {
            return false;
        }

        return $user->isAdmin() || $this->scope->coordinates($user, $block)
            || ($consultation->lecturer_id === $user->id && $this->scope->isBlockLecturer($user, $block));
    }

    public function cancel(User $user, Consultation $consultation): bool
    {
        return $this->hold($user, $consultation)
            || ($consultation->requested_by_id === $user->id && $consultation->team !== null
                && $this->studentMember($user, $consultation->team));
    }
}
