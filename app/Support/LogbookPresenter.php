<?php

namespace App\Support;

use App\Enums\ReviewDecision;
use App\Models\Logbook;
use App\Models\LogbookActivity;
use App\Models\LogbookReview;
use App\Models\User;
use App\Services\LogbookService;
use App\Support\Access\ClosedTerms;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * One week of one student as plain data, with its text: for the author and the
 * lecturers of the class only. Reads loaded relations, so that a list of weeks
 * costs a fixed number of queries.
 */
class LogbookPresenter
{
    /** What of() reads, for eager loading. */
    public const RELATIONS = [
        'activities.evidences', 'activities.task:id,title', 'marks', 'reviews.reviewer:id,name', 'reviews.remarks', 'submissions',
    ];

    public function __construct(private readonly LogbookService $logbooks) {}

    /**
     * @param  Collection<int, User>  $reviewers  the lecturers expected to review the team
     */
    public function week(?Logbook $logbook, BlockCalendar $calendar, CarbonImmutable $weekStart, Collection $reviewers, User $viewer): array
    {
        $activities = $logbook?->activities->sortBy([['activity_date', 'asc'], ['id', 'asc']]) ?? collect();
        $marks = $logbook?->marks->keyBy(fn ($mark) => $mark->mark_date->toDateString()) ?? collect();
        $byDay = $activities->groupBy(fn (LogbookActivity $a) => $a->activity_date->toDateString());
        $today = CarbonImmutable::today();

        $days = collect(range(0, 6))->map(function (int $offset) use ($calendar, $weekStart, $byDay, $marks, $today) {
            $day = $weekStart->addDays($offset);
            $date = $day->toDateString();
            $mark = $marks->get($date);

            return [
                'date' => $date,
                'label' => $day->format('D j M'),
                'working' => $offset < 5 && $calendar->contains($day) && $calendar->exceptionOn($day) === null,
                'exception' => $calendar->exceptionOn($day),
                // A day that can be recorded: inside the block and not in the future.
                'recordable' => $calendar->contains($day) && ! $day->isAfter($today),
                'today' => $day->equalTo($today),
                'activities' => $byDay->get($date, collect())->map(fn (LogbookActivity $a) => [
                    'id' => $a->id,
                    'description' => $a->description,
                    'hours' => (float) $a->hours,
                    'task_id' => $a->task_id,
                    'task' => $a->task?->title,
                    'lateDays' => $a->late_days,
                    'evidences' => $a->evidences->map(fn ($e) => [
                        'id' => $e->id, 'type' => $e->type, 'ref' => $e->ref ?? $e->commit_hash, 'status' => $e->verification_status,
                    ])->values(),
                ])->values(),
                'mark' => $mark ? [
                    'id' => $mark->id, 'reason' => $mark->reason->value, 'note' => $mark->note, 'lateDays' => $mark->late_days,
                ] : null,
            ];
        });

        $missing = $this->logbooks->unaccounted($calendar, $weekStart, $activities->pluck('activity_date')->concat($marks->values()->pluck('mark_date')));

        return [
            'logbookId' => $logbook?->id,
            'start' => $weekStart->toDateString(),
            'number' => $calendar->number($weekStart),
            'label' => $weekStart->format('j M').' to '.$weekStart->addDays(6)->format('j M Y'),
            'status' => $logbook?->status->value ?? 'draft',
            'version' => $logbook?->version ?? 1,
            'submitted' => $logbook?->submitted_at !== null,
            'submittedAt' => $logbook?->submitted_at?->format('d M Y H:i'),
            'lateDays' => $logbook?->is_late ? $logbook->late_days : null,
            'reopened' => $logbook?->reopened_at !== null,
            'reopenReason' => $logbook?->reopen_reason,
            'hours' => round((float) $activities->sum('hours'), 1),
            'marked' => $marks->countBy(fn ($mark) => $mark->reason->value)->all(),
            'dailyCap' => $calendar->setting('daily_cap'),
            'days' => $days,
            'missing' => array_map(fn (CarbonImmutable $day) => $day->format('D j M'), $missing),
            'coverage' => $this->coverage($logbook, $reviewers),
            'reviews' => $logbook ? $this->reviews($logbook, $viewer) : [],
            'versions' => $logbook ? $logbook->submissions->where('version', '<', $logbook->version)->sortByDesc('version')->map(fn ($s) => [
                'version' => $s->version,
                'submittedAt' => $s->submitted_at->format('d M Y H:i'),
                'activities' => $s->snapshot['activities'],
                'marks' => $s->snapshot['marks'],
            ])->values() : [],
        ];
    }

    /** "2 of 3 lecturers reviewed": the current version, expected lecturers only (LOG-22). */
    public function coverage(?Logbook $logbook, Collection $reviewers): array
    {
        $done = $logbook?->reviews->where('version', $logbook->version)->pluck('reviewer_id')->flip() ?? collect();
        [$reviewed, $waiting] = $reviewers->partition(fn (User $user) => $done->has($user->id));

        return [
            'reviewed' => $reviewed->count(),
            'expected' => $reviewers->count(),
            'waiting' => $waiting->pluck('name')->values(),
        ];
    }

    private function reviews(Logbook $logbook, User $viewer): Collection
    {
        // Nothing of a closed term changes, so no button is offered for it.
        $open = ! app(ClosedTerms::class)->covers([$logbook]);

        return $logbook->reviews->sortBy([['created_at', 'asc'], ['id', 'asc']])->map(fn (LogbookReview $review) => [
            'id' => $review->id,
            'reviewer' => $review->reviewer?->name,
            'decision' => $review->decision?->value,
            'comment' => $review->comment,
            'version' => $review->version,
            'at' => $review->created_at->format('d M Y H:i'),
            'openRequest' => $review->decision === ReviewDecision::RequestRevision && $review->resolved_at === null,
            'resolved' => $review->resolved_at?->format('d M Y'),
            'resolveReason' => $review->resolve_reason,
            'remarks' => $review->remarks->map(fn ($r) => ['activityId' => $r->logbook_activity_id, 'remark' => $r->remark])->values(),
            'canEdit' => $open && $review->reviewer_id === $viewer->id && $this->logbooks->isEditable($review, $logbook),
            'canResolve' => $open && $review->reviewer_id === $viewer->id && $review->isOpenRequest() && $review->version < $logbook->version,
        ])->values();
    }
}
