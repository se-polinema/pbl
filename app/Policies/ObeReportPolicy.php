<?php

namespace App\Policies;

use App\Models\ObeReport;
use App\Models\PblBlock;
use App\Models\User;

class ObeReportPolicy extends Policy
{
    protected array $openWhenClosed = ['view', 'viewAllEvaluations'];

    public function view(User $user, PblBlock $block): bool
    {
        return $this->scope->readsBlock($user, $block);
    }

    /** Teaching evaluation results of every lecturer, not only one's own. */
    public function viewAllEvaluations(User $user, PblBlock $block): bool
    {
        return $user->isAdmin() || $this->scope->coordinates($user, $block) || $this->scope->oversees($user, $block);
    }

    public function generate(User $user, PblBlock $block): bool
    {
        return $user->isAdmin() || $this->scope->coordinates($user, $block) || $this->scope->headsProgram($user, $block);
    }

    public function finalize(User $user, ObeReport $report): bool
    {
        $block = PblBlock::find($report->pbl_block_id);

        return $block !== null && $this->scope->headsProgram($user, $block);
    }
}
