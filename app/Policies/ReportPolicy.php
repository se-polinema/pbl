<?php

namespace App\Policies;

use App\Models\PblBlock;
use App\Models\Team;
use App\Models\User;

class ReportPolicy extends Policy
{
    public function block(User $user, PblBlock $block): bool
    {
        return $this->scope->readsBlock($user, $block);
    }

    public function logbook(User $user, Team $team): bool
    {
        return $team->block !== null && $this->scope->readsBlock($user, $team->block);
    }
}
