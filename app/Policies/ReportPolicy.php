<?php

namespace App\Policies;

use App\Models\PblBlock;
use App\Models\Team;
use App\Models\User;

class ReportPolicy extends Policy
{
    /** Exports only. */
    protected array $openWhenClosed = ['*'];

    public function block(User $user, PblBlock $block): bool
    {
        return $this->scope->readsBlock($user, $block);
    }

    /**
     * Program coordinator, kaprodi and kajur export grades only once the block is
     * completed; lecturers of the block and admin at any time (OVS-5, OVS-6).
     */
    public function grades(User $user, PblBlock $block): bool
    {
        return $this->block($user, $block)
            && ($user->isAdmin() || $this->teaches($user, $block) || $this->scope->gradesReleased($block));
    }

    /** The export carries logbook text (OVS-1). */
    public function logbook(User $user, Team $team): bool
    {
        return $this->scope->teachesTeam($user, $team);
    }
}
