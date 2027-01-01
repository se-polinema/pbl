<?php

namespace App\Policies;

use App\Models\PblBlock;
use App\Models\User;

/** The Approvals list is for those who coordinate blocks. */
class ApprovalQueuePolicy extends Policy
{
    public function viewAny(User $user): bool
    {
        if ($user->hasRole('program_coordinator')) {
            return $user->study_program_id !== null;
        }

        return $user->isLecturer() && $this->scope->coordinatedBlocks(PblBlock::query(), $user)->exists();
    }
}
