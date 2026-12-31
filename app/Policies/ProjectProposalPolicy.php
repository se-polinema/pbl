<?php

namespace App\Policies;

use App\Models\ProjectProposal;
use App\Models\User;

class ProjectProposalPolicy extends Policy
{
    /** Approving and rejecting are academic decisions: no admin. */
    public function review(User $user, ProjectProposal $proposal): bool
    {
        $block = $proposal->project?->pblBlock;

        return $block !== null
            && ($this->scope->coordinates($user, $block) || $this->scope->headsProgram($user, $block));
    }
}
