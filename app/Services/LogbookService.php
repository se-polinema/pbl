<?php

namespace App\Services;

use App\Enums\BlockStatus;
use App\Enums\EvidenceType;
use App\Enums\LogbookStatus;
use App\Enums\NoActivityReason;
use App\Enums\ReviewDecision;
use App\Enums\ReviewState;
use App\Jobs\VerifyLogbookEvidence;
use App\Models\Logbook;
use App\Models\LogbookActivity;
use App\Models\LogbookDayMark;
use App\Models\LogbookEvidence;
use App\Models\LogbookReview;
use App\Models\LogbookReviewExpectation;
use App\Models\PblBlock;
use App\Models\Team;
use App\Models\User;
use App\Notifications\LogbookResubmitted;
use App\Notifications\LogbookReviewed;
use App\Support\Access\Scope;
use App\Support\BlockCalendar;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * The weekly logbook (PRD-14): students record per day and submit per week, the
 * lecturers of the team's class review. Refusals are \DomainException, with a
 * message for the user.
 */
class LogbookService
{
    public function __construct(private readonly Scope $scope) {}

    // ── Recording ───────────────────────────────────────────────────────────

    /** @param array{activity_date: string, description: string, hours: float|string, task_id?: ?string} $data */
    public function addActivity(Team $team, User $student, array $data): LogbookActivity
    {
        [$calendar, $date] = $this->day($team, $student, $data['activity_date']);

        return DB::transaction(function () use ($team, $student, $data, $calendar, $date) {
            $logbook = $this->lock($this->openWeek($team, $student, $calendar, $date));
            $this->assertEditable($logbook);
            $this->assertWithinCap($logbook, $calendar, $date, (float) $data['hours']);
            $this->assertTaskOfTeam($team, $data['task_id'] ?? null);

            $logbook->marks()->where('mark_date', $date->toDateString())->delete();
            $late = $calendar->lateDays($date);

            return $logbook->activities()->create([
                'activity_date' => $date->toDateString(),
                'description' => $data['description'],
                'hours' => $data['hours'],
                'task_id' => $data['task_id'] ?? null,
                'is_late' => $late > 0,
                'late_days' => $late,
            ]);
        });
    }

    /** The date of an entry stays; to move it, remove it and add it again. */
    public function updateActivity(LogbookActivity $activity, array $data): LogbookActivity
    {
        return DB::transaction(function () use ($activity, $data) {
            $logbook = $this->lock($activity->logbook);
            $this->assertEditable($logbook);
            $this->assertWithinCap($logbook, $this->calendar($logbook->team), $activity->activity_date, (float) $data['hours'], $activity->id);
            $this->assertTaskOfTeam($logbook->team, $data['task_id'] ?? null);

            $activity->update([
                'description' => $data['description'],
                'hours' => $data['hours'],
                'task_id' => $data['task_id'] ?? null,
            ]);

            return $activity;
        });
    }

    public function removeActivity(LogbookActivity $activity): void
    {
        DB::transaction(function () use ($activity) {
            $this->assertEditable($this->lock($activity->logbook));
            $activity->delete();
        });
    }

    /** @param array{mark_date: string, reason: string|NoActivityReason, note?: ?string} $data */
    public function markDay(Team $team, User $student, array $data): LogbookDayMark
    {
        [$calendar, $date] = $this->day($team, $student, $data['mark_date']);
        $reason = $data['reason'] instanceof NoActivityReason ? $data['reason'] : NoActivityReason::from($data['reason']);
        $note = trim((string) ($data['note'] ?? '')) ?: null;

        if ($reason === NoActivityReason::Other && $note === null) {
            throw new \DomainException('Write a note that says why there was no PBL activity.');
        }

        return DB::transaction(function () use ($team, $student, $calendar, $date, $reason, $note) {
            $logbook = $this->lock($this->openWeek($team, $student, $calendar, $date));
            $this->assertEditable($logbook);

            if ($logbook->activities()->where('activity_date', $date->toDateString())->exists()) {
                throw new \DomainException('That day has activities. Remove them before marking it as without PBL activity.');
            }

            $mark = $logbook->marks()->where('mark_date', $date->toDateString())->first();

            if ($mark) {
                $mark->update(['reason' => $reason, 'note' => $note]);

                return $mark;
            }

            $late = $calendar->lateDays($date);

            return $logbook->marks()->create([
                'mark_date' => $date->toDateString(),
                'reason' => $reason,
                'note' => $note,
                'is_late' => $late > 0,
                'late_days' => $late,
            ]);
        });
    }

    public function unmarkDay(LogbookDayMark $mark): void
    {
        DB::transaction(function () use ($mark) {
            $this->assertEditable($this->lock($mark->logbook));
            $mark->delete();
        });
    }

    public function addEvidence(LogbookActivity $activity, array $evidence): LogbookEvidence
    {
        $type = $evidence['type'] instanceof EvidenceType ? $evidence['type'] : EvidenceType::from($evidence['type']);

        if ($type === EvidenceType::GitCommit && empty($evidence['commit_hash'])) {
            throw new \DomainException('A commit hash is required for a Git commit.');
        }

        return DB::transaction(function () use ($activity, $evidence, $type) {
            $this->assertEditable($this->lock($activity->logbook));

            return $activity->evidences()->create([
                'logbook_id' => $activity->logbook_id,
                'type' => $type,
                'ref' => $evidence['ref'] ?? null,
                'commit_hash' => $evidence['commit_hash'] ?? null,
                'provider' => $evidence['provider'] ?? null,
            ]);
        });
    }

    public function removeEvidence(LogbookEvidence $evidence): void
    {
        DB::transaction(function () use ($evidence) {
            $this->assertEditable($this->lock($evidence->logbook));
            $evidence->delete();
        });
    }

    // ── Submitting ──────────────────────────────────────────────────────────

    /** Hands the week in, or in again after a revision request or a reopening (LOG-31). */
    public function submitWeek(Logbook $logbook): Logbook
    {
        $logbook = DB::transaction(function () use ($logbook) {
            $logbook = $this->lock($logbook);
            $this->assertEditable($logbook);
            $calendar = $this->calendar($logbook->team);
            $activities = $logbook->activities()->with('evidences')->orderBy('activity_date')->orderBy('id')->get();
            $marks = $logbook->marks()->orderBy('mark_date')->get();

            if ($activities->isEmpty() && $marks->isEmpty()) {
                throw new \DomainException('There is nothing to submit in this week yet.');
            }

            $missing = $this->unaccounted($calendar, CarbonImmutable::parse($logbook->week_start->toDateString()), $activities->pluck('activity_date')->concat($marks->pluck('mark_date')));

            if ($missing !== []) {
                throw new \DomainException('Record an activity or mark the day as without PBL activity: '
                    .implode(', ', array_map(fn (CarbonImmutable $day) => $day->format('D j M'), $missing)).'.');
            }

            $first = $logbook->submitted_at === null;
            $due = $calendar->dueAt($logbook->week_start);
            $late = $first && now()->gt($due);
            $logbook->version = $first ? 1 : $logbook->version + 1;

            if ($first) {
                $logbook->is_late = $late;
                $logbook->late_days = $late ? (int) ceil($due->diffInDays(now(), true)) : 0;
            }

            $logbook->fill(['submitted_at' => now(), 'locked_at' => now(), 'reopened_at' => null]);
            // The decision of before the every-lecturer rule covers version 1 only.
            $logbook->verified_by_one = false;
            $logbook->save();

            $logbook->submissions()->create([
                'version' => $logbook->version,
                'submitted_at' => now(),
                'is_late' => $late,
                'snapshot' => $this->snapshot($activities, $marks),
            ]);

            $this->expectReviews($logbook);
            $this->deriveStatus($logbook);

            return $logbook;
        });

        // Outbound calls do not belong in the web request (HARD-18).
        VerifyLogbookEvidence::dispatch($logbook);

        if ($logbook->version > 1) {
            $this->scope->reviewersOf($logbook->team)
                ->whereIn('id', $logbook->reviews()->where('version', '<', $logbook->version)->pluck('reviewer_id'))
                ->each->notify(new LogbookResubmitted($logbook));
        }

        return $logbook;
    }

    // ── Reviewing ───────────────────────────────────────────────────────────

    /**
     * @param  array{version?: int, decision?: ?string, comment?: ?string, remarks?: array<string, ?string>}  $data
     *                                                                                                              remarks are keyed by activity id
     */
    public function addReview(Logbook $logbook, User $lecturer, array $data): LogbookReview
    {
        $review = DB::transaction(function () use ($logbook, $lecturer, $data) {
            $logbook = $this->lock($logbook);

            if ($logbook->submitted_at === null) {
                throw new \DomainException('This week has not been submitted.');
            }
            if (isset($data['version']) && (int) $data['version'] !== $logbook->version) {
                throw new \DomainException('The student submitted a new version meanwhile. Read it before reviewing.');
            }

            [$decision, $comment, $remarks] = $this->reviewContent($logbook, $data);

            // A new decision of the same lecturer replaces their open requests.
            if ($decision !== null) {
                $this->closeOwnRequests($logbook, $lecturer);
            }

            $review = $logbook->reviews()->create([
                'reviewer_id' => $lecturer->id,
                'version' => $logbook->version,
                'decision' => $decision,
                'comment' => $comment,
            ]);
            $this->saveRemarks($review, $remarks);
            $this->recordReview($logbook, $lecturer);
            $this->deriveStatus($logbook);

            return $review;
        });

        $review->logbook->user->notify(new LogbookReviewed($review));

        return $review;
    }

    /** One's own review, until the student resubmits or another review follows (LOG-26). */
    public function updateReview(LogbookReview $review, array $data): LogbookReview
    {
        return DB::transaction(function () use ($review, $data) {
            $logbook = $this->lock($review->logbook);

            if (! $this->isEditable($review, $logbook)) {
                throw new \DomainException('This review can no longer be changed. Add a new one.');
            }

            [$decision, $comment, $remarks] = $this->reviewContent($logbook, $data);

            $review->update(['decision' => $decision, 'comment' => $comment]);
            $review->remarks()->delete();
            $this->saveRemarks($review, $remarks);
            $this->deriveStatus($logbook);

            return $review;
        });
    }

    public function isEditable(LogbookReview $review, Logbook $logbook): bool
    {
        return $review->version === $logbook->version
            && $review->resolved_at === null
            && ! $logbook->reviews->contains(fn (LogbookReview $other) => $other->id !== $review->id
                && ($other->created_at->gt($review->created_at)
                    || ($other->created_at->eq($review->created_at) && $other->id > $review->id)));
    }

    /**
     * Closes a revision request after the student resubmitted: by its author, or
     * by a coordinator when the author has not responded in time (LOG-28).
     */
    public function resolveRevision(LogbookReview $review, User $actor, ?string $reason = null): void
    {
        DB::transaction(function () use ($review, $actor, $reason) {
            $logbook = $this->lock($review->logbook);

            if (! $review->refresh()->isOpenRequest()) {
                throw new \DomainException('This revision request is already closed.');
            }

            if ($review->reviewer_id !== $actor->id) {
                if (trim((string) $reason) === '') {
                    throw new \DomainException('A reason is needed to close another lecturer\'s request.');
                }
                $days = $this->calendar($logbook->team)->setting('stale_revision_days');

                if (! $this->isStale($review, $logbook, $days)) {
                    throw new \DomainException("A request can be closed for its author once they have not responded for {$days} days after the resubmission.");
                }
            } elseif ($review->version >= $logbook->version) {
                throw new \DomainException('The student has not resubmitted yet.');
            }

            $review->update(['resolved_at' => now(), 'resolved_by_id' => $actor->id, 'resolve_reason' => $reason ?: null]);
            $this->deriveStatus($logbook);
        });
    }

    /** Resubmitted longer ago than the threshold, without a later review by the author. */
    public function isStale(LogbookReview $review, Logbook $logbook, int $days): bool
    {
        $answered = $logbook->submissions->where('version', '>', $review->version)->sortBy('version')->first();

        return $answered !== null
            && $answered->submitted_at->lte(now()->subDays($days))
            && ! $logbook->reviews->contains(fn (LogbookReview $later) => $later->reviewer_id === $review->reviewer_id
                && $later->version > $review->version);
    }

    /**
     * LOG-27, and the only writer of `status`. A request holds the week back
     * until the student resubmits; it stays open until its author closes it, and
     * meanwhile the week cannot be verified.
     */
    public function deriveStatus(Logbook $logbook): LogbookStatus
    {
        $open = $logbook->reviews()->where('decision', ReviewDecision::RequestRevision)->whereNull('resolved_at')->pluck('version');

        $status = match (true) {
            $logbook->submitted_at === null => LogbookStatus::Draft,
            $open->contains($logbook->version) => LogbookStatus::NeedsRevision,
            $open->isEmpty() && $this->approvedByAll($logbook) => LogbookStatus::Verified,
            default => LogbookStatus::Submitted,
        };

        $logbook->forceFill(['status' => $status])->save();

        return $status;
    }

    // ── Coordinator ─────────────────────────────────────────────────────────

    /** Lets the student record and submit a week again, after the block has moved on (LOG-17). */
    public function reopenWeek(Team $team, User $student, CarbonInterface|string $weekStart, User $actor, string $reason): Logbook
    {
        $calendar = $this->calendar($team);
        $monday = BlockCalendar::monday($weekStart);

        if ($monday->lt($calendar->firstWeek()) || $monday->gt($calendar->end())) {
            throw new \DomainException('That week is not part of the block.');
        }
        if (! $this->scope->isTeamMember($student, $team)) {
            throw new \DomainException('That student is not a member of the team.');
        }

        $logbook = $this->openWeek($team, $student, $calendar, $monday);
        $logbook->update(['reopened_at' => now(), 'reopened_by_id' => $actor->id, 'reopen_reason' => $reason]);

        activity()->performedOn($logbook)->causedBy($actor)->withProperties(['reason' => $reason])->log('logbook week reopened');

        return $logbook;
    }

    // ── Rules ───────────────────────────────────────────────────────────────

    /** Whether the student may change the week now. */
    public function isOpen(?Logbook $logbook, PblBlock $block): bool
    {
        if ($logbook?->reopened_at !== null) {
            return true;
        }

        return ! in_array($block->status, [BlockStatus::Grading, BlockStatus::Completed], true)
            && ($logbook === null || in_array($logbook->status, [LogbookStatus::Draft, LogbookStatus::NeedsRevision], true));
    }

    /**
     * @param  iterable<CarbonInterface>  $accounted  the dates with an activity or a mark
     * @return list<CarbonImmutable> the working days still to be accounted for
     */
    public function unaccounted(BlockCalendar $calendar, CarbonImmutable $weekStart, iterable $accounted): array
    {
        $done = collect($accounted)->map(fn (CarbonInterface $date) => $date->toDateString())->flip();

        return array_values(array_filter($calendar->requiredDays($weekStart), fn (CarbonImmutable $day) => ! $done->has($day->toDateString())));
    }

    private function calendar(Team $team): BlockCalendar
    {
        return BlockCalendar::for($team->block);
    }

    /** @return array{0: BlockCalendar, 1: CarbonImmutable} */
    private function day(Team $team, User $student, string $date): array
    {
        if (! $this->scope->isTeamMember($student, $team)) {
            throw new \DomainException('User is not a member of this team.');
        }

        $calendar = $this->calendar($team);
        $date = CarbonImmutable::parse($date)->startOfDay();

        if (! $calendar->contains($date)) {
            throw new \DomainException('The date is outside the block.');
        }
        if ($date->isAfter(CarbonImmutable::today())) {
            throw new \DomainException('A day that has not come yet cannot be recorded.');
        }

        return [$calendar, $date];
    }

    /** The student's logbook of the week holding the date, created when there is none (LOG-1). */
    private function openWeek(Team $team, User $student, BlockCalendar $calendar, CarbonImmutable $date): Logbook
    {
        $monday = BlockCalendar::monday($date);
        $key = ['team_id' => $team->id, 'user_id' => $student->id];
        $find = fn () => Logbook::where($key)->where('week_start', $monday->toDateString())->first();

        $logbook = $find();

        if ($logbook === null) {
            $logbook = Logbook::createOrFirst($key + ['week_start' => $monday->toDateString()], [
                'milestone_id' => $calendar->milestoneFor($monday)?->id,
            ]);
        }

        return $logbook->setRelation('team', $team);
    }

    /** Reads the row again under a lock, so that two writers decide one after the other. */
    private function lock(Logbook $logbook): Logbook
    {
        $fresh = Logbook::whereKey($logbook->id)->lockForUpdate()->firstOrFail();

        return $fresh->setRelation('team', $logbook->team);
    }

    private function assertEditable(Logbook $logbook): void
    {
        if (! $this->isOpen($logbook, $logbook->team->block)) {
            throw new \DomainException(match (true) {
                in_array($logbook->team->block->status, [BlockStatus::Grading, BlockStatus::Completed], true) => 'The block is being graded. Ask your coordinator to reopen the week.',
                default => 'This week is submitted and cannot be changed.',
            });
        }
    }

    private function assertWithinCap(Logbook $logbook, BlockCalendar $calendar, CarbonInterface $date, float $hours, ?string $except = null): void
    {
        $cap = $calendar->setting('daily_cap');
        $taken = (float) $logbook->activities()->where('activity_date', $date->toDateString())
            ->when($except, fn ($q) => $q->whereKeyNot($except))
            ->sum('hours');

        if ($taken + $hours > $cap) {
            throw new \DomainException("A day holds at most {$cap} hours; {$taken} are recorded already.");
        }
    }

    private function assertTaskOfTeam(Team $team, ?string $taskId): void
    {
        if ($taskId !== null && ! $team->tasks()->whereKey($taskId)->exists()) {
            throw new \DomainException('That task is not one of the team.');
        }
    }

    private function snapshot($activities, $marks): array
    {
        return [
            'activities' => $activities->map(fn (LogbookActivity $a) => [
                'id' => $a->id,
                'date' => $a->activity_date->toDateString(),
                'description' => $a->description,
                'hours' => (float) $a->hours,
                'task_id' => $a->task_id,
                'is_late' => $a->is_late,
                'evidences' => $a->evidences->map(fn (LogbookEvidence $e) => [
                    'id' => $e->id, 'type' => $e->type->value, 'ref' => $e->ref ?? $e->commit_hash,
                ])->values()->all(),
            ])->values()->all(),
            'marks' => $marks->map(fn (LogbookDayMark $m) => [
                'date' => $m->mark_date->toDateString(), 'reason' => $m->reason->value, 'note' => $m->note, 'is_late' => $m->is_late,
            ])->values()->all(),
        ];
    }

    /**
     * LOG-27b: one record per lecturer of the class. After a resubmission the
     * days restart only for those with an open request on the week.
     */
    private function expectReviews(Logbook $logbook): void
    {
        $asking = $logbook->reviews()->where('decision', ReviewDecision::RequestRevision)->whereNull('resolved_at')->pluck('reviewer_id')->flip();
        $records = $logbook->expectations()->get()->keyBy('lecturer_id');
        $due = now()->addDays(7);

        foreach ($this->scope->reviewersOf($logbook->team) as $lecturer) {
            $record = $records->get($lecturer->id);

            if ($record === null) {
                $logbook->expectations()->create(['lecturer_id' => $lecturer->id, 'due_at' => $due, 'state' => ReviewState::Pending]);
            } elseif ($asking->has($lecturer->id)) {
                $record->update(['due_at' => $due, 'state' => ReviewState::Pending, 'reviewed_at' => null]);
            }
        }
    }

    private function recordReview(Logbook $logbook, User $lecturer): void
    {
        $record = LogbookReviewExpectation::firstOrNew(['logbook_id' => $logbook->id, 'lecturer_id' => $lecturer->id]);
        $record->due_at ??= $logbook->submitted_at->copy()->addDays(7);

        if ($record->reviewed_at !== null) {
            return;
        }

        $record->fill([
            'state' => now()->lte($record->due_at) ? ReviewState::ReviewedOnTime : ReviewState::ReviewedLate,
            'reviewed_at' => now(),
        ])->save();
    }

    private function approvedByAll(Logbook $logbook): bool
    {
        if ($logbook->verified_by_one) {
            return true;
        }

        $expected = $this->scope->reviewersOf($logbook->team)->pluck('id');
        $approved = $logbook->reviews()->where('version', $logbook->version)->where('decision', ReviewDecision::Approve)->pluck('reviewer_id');

        return $expected->isNotEmpty() && $expected->diff($approved)->isEmpty();
    }

    /** @return array{0: ?ReviewDecision, 1: ?string, 2: array<string, string>} */
    private function reviewContent(Logbook $logbook, array $data): array
    {
        $decision = ($data['decision'] ?? null) ? ReviewDecision::from($data['decision']) : null;
        $comment = trim((string) ($data['comment'] ?? '')) ?: null;
        $remarks = array_filter(array_map(fn ($remark) => trim((string) $remark), $data['remarks'] ?? []), fn (string $r) => $r !== '');

        if ($decision === null && $comment === null && $remarks === []) {
            throw new \DomainException('Write a comment or choose a decision.');
        }
        if ($decision === ReviewDecision::RequestRevision) {
            if ($comment === null) {
                throw new \DomainException('Say what has to be revised.');
            }
            if (in_array($logbook->team->block->status, [BlockStatus::Grading, BlockStatus::Completed], true)) {
                throw new \DomainException('A revision cannot be requested once the block is being graded.');
            }
        }
        if ($remarks !== [] && $logbook->activities()->whereIn('id', array_keys($remarks))->count() !== count($remarks)) {
            throw new \DomainException('A remark refers to an entry that is not in this week. Reload the page.');
        }

        return [$decision, $comment, $remarks];
    }

    private function saveRemarks(LogbookReview $review, array $remarks): void
    {
        foreach ($remarks as $activityId => $remark) {
            $review->remarks()->create(['logbook_activity_id' => $activityId, 'remark' => $remark]);
        }
    }

    private function closeOwnRequests(Logbook $logbook, User $lecturer): void
    {
        $logbook->reviews()->where('reviewer_id', $lecturer->id)
            ->where('decision', ReviewDecision::RequestRevision)->whereNull('resolved_at')
            ->get()->each->update(['resolved_at' => now(), 'resolved_by_id' => $lecturer->id]);
    }
}
