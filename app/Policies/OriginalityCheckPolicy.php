<?php

namespace App\Policies;

use App\Models\OriginalityCheck;
use App\Models\Team;
use App\Models\User;

class OriginalityCheckPolicy extends Policy
{
    public function viewAny(User $user, Team $team): bool
    {
        return $this->teamOrReader($user, $team);
    }

    public function create(User $user, Team $team): bool
    {
        return $this->studentMember($user, $team) || $this->adminOrManages($user, $team->block);
    }

    public function update(User $user, OriginalityCheck $check): bool
    {
        return $check->team !== null && $this->create($user, $check->team);
    }
}
