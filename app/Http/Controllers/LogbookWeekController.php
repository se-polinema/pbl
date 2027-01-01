<?php

namespace App\Http\Controllers;

use App\Enums\ReviewDecision;
use App\Models\BlockCalendarException;
use App\Models\Logbook;
use App\Models\LogbookReview;
use App\Models\PblBlock;
use App\Models\Team;
use App\Models\User;
use App\Services\LogbookService;
use App\Services\LogbookStats;
use App\Support\Access\Scope;
use App\Support\BlockCalendar;
use App\Support\Uuid;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The coordinator's side of the logbook: weeks without activity, thresholds,
 * reopening and stale revision requests. No entry or review text is sent
 * (D62, D64).
 */
class LogbookWeekController extends Controller
{
    public function show(Request $request, PblBlock $pblBlock, LogbookStats $stats, LogbookService $service, Scope $scope): Response
    {
        Gate::authorize('viewLogbookWeeks', $pblBlock);

        $calendar = BlockCalendar::for($pblBlock);
        $teams = $pblBlock->teams()->with('classGroup:id,name')->orderBy('name')->get();
        $team = $teams->firstWhere('id', Uuid::orFail($request->query('team'))) ?? $teams->first();

        return Inertia::render('Logbook/Weeks', [
            'block' => $pblBlock->only(['id', 'name']),
            'teams' => $teams->map(fn (Team $t) => ['id' => $t->id, 'name' => $t->name, 'class' => $t->classGroup?->name])->values(),
            'team' => $team?->id,
            'members' => $team ? $this->members($team->setRelation('block', $pblBlock), $calendar, $stats, $scope) : [],
            'stale' => $this->stale($pblBlock, $calendar, $service),
            'exceptions' => $pblBlock->calendarExceptions()->orderBy('date_from')->get()->map(fn (BlockCalendarException $e) => [
                'id' => $e->id, 'from' => $e->date_from->toDateString(), 'to' => $e->date_to->toDateString(), 'label' => $e->label,
            ]),
            'settings' => collect(BlockCalendar::DEFAULTS)->map(fn ($default, string $key) => $calendar->setting($key)),
            'calendar' => ['from' => $calendar->start->toDateString(), 'to' => $calendar->end()->toDateString()],
            'can' => ['manage' => Gate::allows('manageLogbookCalendar', $pblBlock)],
        ]);
    }

    /** Statuses and review coverage per week, without text (LOG-22). */
    private function members(Team $team, BlockCalendar $calendar, LogbookStats $stats, Scope $scope)
    {
        $members = User::whereIn('id', $team->members()->select('user_id'))->orderBy('name')->get(['id', 'name']);
        $figures = $stats->ofTeam($team->id, $members->pluck('id'), $calendar);
        $expected = $scope->reviewersOf($team)->pluck('id');
        $reviewed = LogbookReview::query()
            ->join('logbooks', fn ($join) => $join->on('logbooks.id', '=', 'logbook_reviews.logbook_id')
                ->on('logbooks.version', '=', 'logbook_reviews.version'))
            ->where('logbooks.team_id', $team->id)
            ->whereIn('logbook_reviews.reviewer_id', $expected)
            ->distinct()->toBase()
            ->get(['logbook_reviews.logbook_id', 'logbook_reviews.reviewer_id'])
            ->countBy('logbook_id');

        return $members->map(fn (User $member) => [
            'id' => $member->id,
            'name' => $member->name,
            'weeks' => array_map(fn (array $week) => [
                'start' => $week['start'],
                'number' => $week['number'],
                'status' => $week['status'],
                'late' => $week['late'],
                'reopened' => $week['reopened'],
                'coverage' => in_array($week['status'], ['submitted', 'verified', 'needs_revision'], true)
                    ? ['reviewed' => $reviewed->get($week['logbookId'], 0), 'expected' => $expected->count()]
                    : null,
            ], $figures[$member->id]['weeks']),
        ])->values();
    }

    /** Requests answered by a resubmission whose author has not come back (LOG-28). */
    private function stale(PblBlock $block, BlockCalendar $calendar, LogbookService $service)
    {
        $days = $calendar->setting('stale_revision_days');

        return LogbookReview::query()
            ->where('decision', ReviewDecision::RequestRevision)
            ->whereNull('resolved_at')
            ->whereHas('logbook', fn ($logbook) => $logbook->whereIn('team_id', $block->teams()->select('id')))
            ->with(['reviewer:id,name', 'logbook.user:id,name', 'logbook.team:id,name', 'logbook.reviews', 'logbook.submissions'])
            ->get()
            ->filter(fn (LogbookReview $review) => $service->isStale($review, $review->logbook, $days))
            ->map(fn (LogbookReview $review) => [
                'id' => $review->id,
                'logbookId' => $review->logbook_id,
                'reviewer' => $review->reviewer?->name,
                'student' => $review->logbook->user?->name,
                'team' => $review->logbook->team?->name,
                'week' => $calendar->number($review->logbook->week_start),
                'at' => $review->created_at->format('d M Y'),
            ])->values();
    }

    public function storeException(Request $request, PblBlock $pblBlock): RedirectResponse
    {
        Gate::authorize('manageLogbookCalendar', $pblBlock);

        $calendar = BlockCalendar::for($pblBlock);
        $data = $request->validate([
            'date_from' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$calendar->start->toDateString()],
            'date_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:date_from', 'before_or_equal:'.$calendar->end()->toDateString()],
            'label' => 'required|string|max:100',
        ]);

        $exception = $pblBlock->calendarExceptions()->create($data + ['created_by_id' => $request->user()->id]);
        activity()->performedOn($exception)->causedBy($request->user())->log('block calendar exception added');

        return back()->with('success', 'Days marked as without scheduled activity.');
    }

    public function destroyException(Request $request, PblBlock $pblBlock, BlockCalendarException $exception): RedirectResponse
    {
        Gate::authorize('manageLogbookCalendar', $pblBlock);
        abort_unless($exception->pbl_block_id === $pblBlock->id, 404);

        activity()->performedOn($exception)->causedBy($request->user())->log('block calendar exception removed');
        $exception->delete();

        return back()->with('success', 'Days need accounting again.');
    }

    public function updateSettings(Request $request, PblBlock $pblBlock): RedirectResponse
    {
        Gate::authorize('manageLogbookCalendar', $pblBlock);

        $data = $request->validate([
            'late_after_days' => 'required|integer|min:0|max:14',
            'daily_cap' => 'required|integer|min:1|max:24',
            'due_days' => 'required|integer|min:1|max:7',
            'stale_revision_days' => 'required|integer|min:1|max:30',
        ]);

        $pblBlock->update(['logbook_settings' => array_map(intval(...), $data)]);

        return back()->with('success', 'Logbook settings saved.');
    }
}
