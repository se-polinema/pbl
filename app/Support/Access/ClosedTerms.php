<?php

namespace App\Support\Access;

use App\Models\AcademicTerm;
use App\Models\BlockCalendarException;
use App\Models\ClassGroup;
use App\Models\Consultation;
use App\Models\Defense;
use App\Models\Deliverable;
use App\Models\Logbook;
use App\Models\Milestone;
use App\Models\MilestoneFeedback;
use App\Models\MilestoneGate;
use App\Models\ObeReport;
use App\Models\OriginalityCheck;
use App\Models\PblBlock;
use App\Models\Project;
use App\Models\ProjectComment;
use App\Models\ProjectProposal;
use App\Models\Rubric;
use App\Models\Task;
use App\Models\Team;

/**
 * Which terms are closed, and which term a record belongs to (D83). Bound as
 * `scoped`, so the list is read once per request or job.
 */
class ClosedTerms
{
    /** @var list<string>|null */
    private ?array $ids = null;

    /** @return list<string> */
    public function ids(): array
    {
        return $this->ids ??= AcademicTerm::whereNotNull('closed_at')->pluck('id')->all();
    }

    public function forget(): void
    {
        $this->ids = null;
    }

    public function has(?string $termId): bool
    {
        return $termId !== null && in_array($termId, $this->ids(), true);
    }

    /** Whether any of these records belongs to a closed term. */
    public function covers(array $subjects): bool
    {
        // Usually no term is closed, and then no record has to be traced to one.
        return $this->ids() !== []
            && collect($subjects)->contains(fn (mixed $subject) => $this->has($this->termOf($subject)));
    }

    /**
     * The term of a record; null for what belongs to no term. Read by query, so
     * that no relation is attached to a model that a page may then show.
     */
    public function termOf(mixed $subject): ?string
    {
        return match (true) {
            $subject instanceof AcademicTerm => $subject->id,
            $subject instanceof PblBlock, $subject instanceof ClassGroup => $subject->academic_term_id,
            $subject instanceof Team, $subject instanceof Milestone, $subject instanceof Project,
            $subject instanceof Rubric, $subject instanceof ObeReport => $this->ofBlock($subject->pbl_block_id),
            $subject instanceof Consultation, $subject instanceof Defense, $subject instanceof Deliverable,
            $subject instanceof Logbook, $subject instanceof MilestoneFeedback, $subject instanceof MilestoneGate,
            $subject instanceof OriginalityCheck, $subject instanceof Task => $this->ofBlock(
                Team::withTrashed()->whereKey($subject->team_id)->value('pbl_block_id')),
            $subject instanceof BlockCalendarException => $this->ofBlock($subject->pbl_block_id),
            $subject instanceof ProjectProposal, $subject instanceof ProjectComment => $this->ofBlock(
                Project::withTrashed()->whereKey($subject->project_id)->value('pbl_block_id')),
            default => null,
        };
    }

    private function ofBlock(?string $blockId): ?string
    {
        return $blockId === null ? null : PblBlock::withTrashed()->whereKey($blockId)->value('academic_term_id');
    }
}
