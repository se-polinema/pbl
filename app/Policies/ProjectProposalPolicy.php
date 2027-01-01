<?php

namespace App\Policies;

use App\Enums\ProposalStatus;
use App\Models\Project;
use App\Models\ProjectProposal;
use App\Models\User;

class ProjectProposalPolicy extends Policy
{
    /** Approving and rejecting are academic decisions: no admin. */
    public function review(User $user, ProjectProposal $proposal): bool
    {
        $block = $proposal->project?->pblBlock;

        return $block !== null && $this->scope->coordinates($user, $block);
    }

    /** Only the proposer edits, and only a proposal sent back for revision (D73). */
    public function revise(User $user, ProjectProposal $proposal): bool
    {
        $block = $proposal->status === ProposalStatus::RevisionRequested && $proposal->proposer_id === $user->id
            ? $proposal->project?->pblBlock
            : null;

        return $block !== null && $user->can('propose', [Project::class, $block]);
    }
}
