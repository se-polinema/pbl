<?php

namespace App\Console\Commands;

use App\Models\ObeReport;
use App\Models\Team;
use App\Services\GradingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Rebuilds the stored CPMK and CPL attainment from the assessments, for use
 * after the formula changes. Safe to run repeatedly.
 */
class RecomputeAttainmentsCommand extends Command
{
    protected $signature = 'attainments:recompute';

    protected $description = 'Recompute the stored CPMK and CPL attainment of every team from its assessments';

    public function handle(GradingService $grading): int
    {
        $teams = Team::withTrashed()
            // A closed term keeps its figures (D83).
            ->whereDoesntHave('block.academicTerm', fn ($term) => $term->whereNotNull('closed_at'))
            ->where(fn ($q) => $q->has('assessments')->orHas('cpmkAttainments')->orHas('cplAttainments'))
            ->get();

        DB::transaction(fn () => $teams->each(fn (Team $team) => $grading->recomputeAttainments($team)));

        $this->info("Recomputed attainments of {$teams->count()} team(s).");

        // Reports keep a copy of the figures. Generating one again resets it to
        // a draft and replaces its improvement actions, so that is left to a person.
        $reports = ObeReport::with('pblBlock')->whereIn('pbl_block_id', $teams->pluck('pbl_block_id'))->get();

        if ($reports->isNotEmpty()) {
            $this->warn('These OBE reports still show the old figures until they are generated again:');
            $reports->each(fn (ObeReport $report) => $this->line(
                "  {$report->pblBlock?->name} (block {$report->pbl_block_id}, {$report->status->value})"
            ));
        }

        return self::SUCCESS;
    }
}
