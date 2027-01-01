<?php

namespace App\Http\Controllers;

use App\Enums\BlockStatus;
use App\Enums\ReviewType;
use App\Models\Logbook;
use App\Models\Team;
use App\Services\ReviewQueue;
use App\Support\Access\Scope;
use App\Support\BlockCalendar;
use App\Support\LogbookPresenter;
use App\Support\Uuid;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ReviewQueueController extends Controller
{
    public function index(Request $request, ReviewQueue $queue, LogbookPresenter $presenter, Scope $scope): Response
    {
        Gate::authorize('review.viewAny');

        $user = $request->user();
        // An unknown type in an old link shows everything.
        $type = ReviewType::tryFrom($request->string('type')->toString());
        $classId = Uuid::orFail($request->query('class'));

        $teams = $queue->page($user, $type, $classId, max(1, $request->integer('page', 1)))->withQueryString();
        $items = $queue->items($user, $teams->pluck('id')->all(), $type);

        // One calendar per block and one list of lecturers per team for the whole page.
        $teams->getCollection()->load('block.academicTerm', 'block.scheduleTemplate');
        $reviewers = $scope->reviewersByTeam($teams->getCollection());
        $calendars = $teams->getCollection()->keyBy('pbl_block_id')->map(fn (Team $team) => BlockCalendar::for($team->block));
        $week = fn (Logbook $logbook, Team $team) => $presenter->week(
            $logbook->setRelation('team', $team), $calendars[$team->pbl_block_id],
            CarbonImmutable::parse($logbook->week_start), $reviewers[$team->id], $user,
        ) + [
            'student' => $logbook->user?->name,
            'canRequestRevision' => ! in_array($team->block->status, [BlockStatus::Grading, BlockStatus::Completed], true),
        ];

        return Inertia::render('Review/Index', [
            'filters' => ['type' => $type, 'class' => $classId],
            'counts'  => $queue->counts($user),
            'classes' => $queue->classes($user, $type),
            'groups'  => $teams->getCollection()
                ->groupBy(fn (Team $team) => $team->class_name ?? '')
                ->map(fn ($ofClass, $class) => [
                    'class' => $class === '' ? null : $class,
                    'teams' => $ofClass->map(fn (Team $team) => [
                        'id'    => $team->id,
                        'name'  => $team->name,
                        'items' => $items->get($team->id, collect())->map(fn (array $item) => $this->present($item, $team, $week))->values(),
                    ])->values(),
                ])->values(),
            'links'   => $teams->linkCollection(),
        ]);
    }

    /** Only what the row shows: no user or evidence model reaches the page. */
    private function present(array $item, Team $team, Closure $week): array
    {
        ['type' => $type, 'model' => $model] = $item;

        $row = [
            'type'      => $type,
            'id'        => $model->id,
            'milestone' => $model->milestone?->label,
            'date'      => $item['at']?->format('d M Y'),
        ];

        return $row + match ($type) {
            ReviewType::Logbooks => ['week' => $week($model, $team)],
            ReviewType::Deliverables => [
                'title'  => $model->title,
                'status' => $model->status,
                'href'   => route('deliverables.show', $model->id),
            ],
            ReviewType::Gates => ['href' => route('milestones.show', $model->milestone_id)],
        };
    }
}
