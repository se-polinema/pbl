<?php

namespace App\Http\Controllers;

use App\Enums\EvidenceType;
use App\Enums\NoActivityReason;
use App\Enums\ReviewDecision;
use App\Models\Logbook;
use App\Models\LogbookActivity;
use App\Models\LogbookDayMark;
use App\Models\LogbookEvidence;
use App\Models\LogbookReview;
use App\Models\Team;
use App\Models\User;
use App\Services\LogbookService;
use App\Services\LogbookStats;
use App\Support\Access\Abilities;
use App\Support\Access\Scope;
use App\Support\BlockCalendar;
use App\Support\LogbookPresenter;
use App\Support\TeamHub;
use App\Support\Uuid;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LogbookController extends Controller
{
    public function __construct(private LogbookService $logbookService) {}

    public function index(Request $request, Team $team, LogbookStats $stats, LogbookPresenter $presenter, Scope $scope): Response
    {
        Gate::authorize('viewAny', [Logbook::class, $team]);

        $user = $request->user();
        $seesAll = Gate::allows('viewAll', [Logbook::class, $team]);
        $calendar = BlockCalendar::for($team->block);

        // Members, and who left but has weeks here, whom lecturers still read.
        $members = User::query()->withTrashed()
            ->whereIn('id', $team->members()->select('user_id'))
            ->orWhereIn('id', Logbook::where('team_id', $team->id)->select('user_id'))
            ->orderBy('name')->get(['id', 'name']);

        $subject = $seesAll
            ? $members->firstWhere('id', Uuid::orFail($request->query('member'))) ?? $members->first()
            : $user;

        $figures = $stats->ofTeam($team->id, $members->pluck('id')->push($user->id)->unique(), $calendar);
        $start = $this->week($request, $calendar);
        $logbook = $subject === null ? null : Logbook::with(LogbookPresenter::RELATIONS)
            ->where('team_id', $team->id)->where('user_id', $subject->id)->where('week_start', $start->toDateString())
            ->first()?->setRelation('team', $team);

        $isMember = ! $seesAll;

        return Inertia::render('Logbook/Index', [
            'hub' => TeamHub::for($user, $team, 'logbook'),
            'team' => $team->only(['id', 'name']),
            'member' => $subject?->only(['id', 'name']),
            'strip' => $subject === null ? [] : $figures[$subject->id]['weeks'],
            'week' => $subject === null ? null : $presenter->week($logbook, $calendar, $start, $scope->reviewersOf($team), $user),
            // Of teammates a student gets statuses only; lecturers get the figures.
            'teammates' => $isMember ? $members->where('id', '!=', $user->id)->map(fn (User $m) => [
                'name' => $m->name, 'weeks' => LogbookStats::statusOnly($figures[$m->id]['weeks']),
            ])->values() : [],
            'summary' => $seesAll ? $members->map(function (User $m) use ($figures, $start) {
                $week = collect($figures[$m->id]['weeks'])->firstWhere('start', $start->toDateString());

                return ['id' => $m->id, 'name' => $m->name, 'week' => ['hours' => $week['hours'] ?? 0, 'marks' => $week['marks'] ?? []]]
                    + collect($figures[$m->id])->except('weeks')->all();
            })->values() : [],
            'tasks' => $isMember ? $team->tasks()->orderBy('title')->get(['id', 'title']) : [],
            'can' => [
                'record' => $isMember && Gate::allows('create', [Logbook::class, $team])
                    && $this->logbookService->isOpen($logbook, $team->block),
                'review' => $logbook !== null && $logbook->submitted_at !== null && Gate::allows('review', $logbook),
                'requestRevision' => ! in_array($team->block->status->value, ['grading', 'completed'], true),
            ],
        ]);
    }

    /** The asked week, or this one, kept inside the block (D55). */
    private function week(Request $request, BlockCalendar $calendar): CarbonImmutable
    {
        $asked = $request->date('week', 'Y-m-d');
        $monday = BlockCalendar::monday($asked ?? CarbonImmutable::today());

        return $monday->max($calendar->firstWeek())->min(BlockCalendar::monday($calendar->end()));
    }

    // ── The student's week ──────────────────────────────────────────────────

    public function storeActivity(Request $request, Team $team): RedirectResponse
    {
        Gate::authorize('create', [Logbook::class, $team]);

        $data = $request->validate($this->activityRules() + ['activity_date' => 'required|date_format:Y-m-d']);

        return $this->attempt(fn () => $this->logbookService->addActivity($team, $request->user(), $data), 'Activity added.');
    }

    public function updateActivity(Request $request, Logbook $logbook, LogbookActivity $activity): RedirectResponse
    {
        Gate::authorize('update', $logbook);
        $this->belongs($logbook, $activity);

        $data = $request->validate($this->activityRules());

        return $this->attempt(fn () => $this->logbookService->updateActivity($activity->setRelation('logbook', $logbook), $data), 'Activity saved.');
    }

    public function destroyActivity(Logbook $logbook, LogbookActivity $activity): RedirectResponse
    {
        Gate::authorize('update', $logbook);
        $this->belongs($logbook, $activity);

        return $this->attempt(fn () => $this->logbookService->removeActivity($activity->setRelation('logbook', $logbook)), 'Activity removed.');
    }

    public function storeMark(Request $request, Team $team): RedirectResponse
    {
        Gate::authorize('create', [Logbook::class, $team]);

        $data = $request->validate([
            'mark_date' => 'required|date_format:Y-m-d',
            'reason' => ['required', Rule::enum(NoActivityReason::class)],
            'note' => 'nullable|string|max:500|required_if:reason,'.NoActivityReason::Other->value,
        ]);

        return $this->attempt(fn () => $this->logbookService->markDay($team, $request->user(), $data), 'Day marked.');
    }

    public function destroyMark(Logbook $logbook, LogbookDayMark $mark): RedirectResponse
    {
        Gate::authorize('update', $logbook);
        $this->belongs($logbook, $mark);

        return $this->attempt(fn () => $this->logbookService->unmarkDay($mark->setRelation('logbook', $logbook)), 'Mark removed.');
    }

    public function storeEvidence(Request $request, Logbook $logbook, LogbookActivity $activity): RedirectResponse
    {
        Gate::authorize('update', $logbook);
        $this->belongs($logbook, $activity);

        $data = $request->validate([
            'type' => ['required', Rule::enum(EvidenceType::class)],
            'ref' => 'nullable|string|max:255|required_unless:type,'.EvidenceType::GitCommit->value,
            'commit_hash' => ['nullable', 'string', 'size:40', 'regex:/^[0-9a-fA-F]+$/'],
            'provider' => 'nullable|string|max:50',
        ]);

        return $this->attempt(fn () => $this->logbookService->addEvidence($activity->setRelation('logbook', $logbook), $data), 'Evidence added.');
    }

    public function destroyEvidence(Logbook $logbook, LogbookEvidence $evidence): RedirectResponse
    {
        Gate::authorize('update', $logbook);
        $this->belongs($logbook, $evidence);

        return $this->attempt(fn () => $this->logbookService->removeEvidence($evidence->setRelation('logbook', $logbook)), 'Evidence removed.');
    }

    public function submit(Logbook $logbook): RedirectResponse
    {
        Gate::authorize('update', $logbook);

        return $this->attempt(fn () => $this->logbookService->submitWeek($logbook), 'Week submitted.');
    }

    // ── Reviews ─────────────────────────────────────────────────────────────

    public function storeReview(Request $request, Logbook $logbook): RedirectResponse
    {
        Gate::authorize('review', $logbook);

        $data = $request->validate($this->reviewRules() + ['version' => 'required|integer|min:1']);

        return $this->attempt(fn () => $this->logbookService->addReview($logbook, $request->user(), $data), 'Review saved.');
    }

    public function updateReview(Request $request, Logbook $logbook, LogbookReview $review): RedirectResponse
    {
        Gate::authorize('amend', [$logbook, $review]);
        $this->belongs($logbook, $review);

        $data = $request->validate($this->reviewRules());

        return $this->attempt(fn () => $this->logbookService->updateReview($review->setRelation('logbook', $logbook), $data), 'Review saved.');
    }

    public function resolveRevision(Request $request, Logbook $logbook, LogbookReview $review): RedirectResponse
    {
        Gate::authorize('resolve', [$logbook, $review]);
        $this->belongs($logbook, $review);

        $data = $request->validate(['reason' => 'nullable|string|max:500']);

        return $this->attempt(
            fn () => $this->logbookService->resolveRevision($review->setRelation('logbook', $logbook), $request->user(), $data['reason'] ?? null),
            'Revision request closed.',
        );
    }

    public function reopen(Request $request, Team $team): RedirectResponse
    {
        Gate::authorize('reopen', [Logbook::class, $team]);

        $data = $request->validate([
            'user_id' => 'bail|required|uuid|exists:users,id',
            'week_start' => 'required|date_format:Y-m-d',
            'reason' => 'required|string|max:500',
        ]);

        return $this->attempt(fn () => $this->logbookService->reopenWeek(
            $team, User::findOrFail($data['user_id']), $data['week_start'], $request->user(), $data['reason'],
        ), 'Week reopened.');
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    private function attempt(Closure $action, string $success): RedirectResponse
    {
        try {
            $action();
        } catch (\DomainException $e) {
            return back()->withErrors(['logbook' => $e->getMessage()]);
        }

        return back()->with('success', $success);
    }

    /** An id of another logbook is not found, whoever owns this one. */
    private function belongs(Logbook $logbook, LogbookActivity|LogbookDayMark|LogbookEvidence|LogbookReview $part): void
    {
        abort_unless($part->logbook_id === $logbook->id, 404);
    }

    private function activityRules(): array
    {
        return [
            'description' => 'required|string|max:2000',
            'hours' => 'required|numeric|min:0.5|max:24',
            'task_id' => 'nullable|bail|uuid',
        ];
    }

    private function reviewRules(): array
    {
        return [
            'decision' => ['nullable', Rule::enum(ReviewDecision::class)],
            'comment' => 'nullable|string|max:2000',
            'remarks' => 'nullable|array',
            'remarks.*' => 'nullable|string|max:1000',
        ];
    }
}
