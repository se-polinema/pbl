<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

class PeerAssessmentPolicy extends Policy
{
    protected array $openWhenClosed = ['viewOwn'];

    public function viewOwn(User $user, Team $team): bool
    {
        return $this->studentMember($user, $team);
    }

    public function submit(User $user, Team $team): bool
    {
        return $this->studentMember($user, $team);
    }
}
