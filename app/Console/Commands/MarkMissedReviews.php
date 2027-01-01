<?php

namespace App\Console\Commands;

use App\Enums\ReviewState;
use App\Models\LogbookReviewExpectation;
use App\Support\Access\ClosedTerms;
use App\Support\Access\Scope;
use Illuminate\Console\Command;

/** The daily part of LOG-27b: a review not given within 7 days is recorded as missed. */
class MarkMissedReviews extends Command
{
    protected $signature = 'logbooks:mark-missed-reviews';

    protected $description = 'Record logbook reviews that are overdue as missed';

    public function handle(Scope $scope, ClosedTerms $closed): int
    {
        $marked = 0;

        LogbookReviewExpectation::query()
            ->where('state', ReviewState::Pending)
            ->where('due_at', '<', now())
            // Nothing of a closed term changes (D83).
            ->whereHas('logbook.team.block', fn ($block) => $block->whereNotIn('academic_term_id', $closed->ids()))
            // A member who left for leave is out of review counts (PRD-17).
            ->whereDoesntHave('logbook', fn ($logbook) => $logbook->ofFormerMember())
            ->with('logbook.team.block')
            ->chunkById(500, function ($records) use ($scope, &$marked) {
                // A lecturer who no longer has the class is not expected any more (D68).
                $reviewers = $scope->reviewersByTeam($records->map(fn ($record) => $record->logbook->team)->unique('id'));
                $due = $records->filter(fn ($record) => $reviewers[$record->logbook->team_id]->contains('id', $record->lecturer_id));

                $marked += LogbookReviewExpectation::whereKey($due->modelKeys())->update(['state' => ReviewState::Missed]);
            });

        $this->info("{$marked} reviews recorded as missed.");

        return self::SUCCESS;
    }
}
