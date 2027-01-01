<?php

namespace App\Http\Controllers;

use App\Enums\ReviewType;
use App\Models\Logbook;
use App\Models\Team;
use App\Services\ReviewQueue;
use App\Support\Uuid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ReviewQueueController extends Controller
{
    public function index(Request $request, ReviewQueue $queue): Response
    {
        Gate::authorize('review.viewAny');

        $user = $request->user();
        // An unknown type in an old link shows everything.
        $type = ReviewType::tryFrom($request->string('type')->toString());
        $classId = Uuid::orFail($request->query('class'));

        $teams = $queue->page($user, $type, $classId, max(1, $request->integer('page', 1)))->withQueryString();
        $items = $queue->items($teams->pluck('id')->all(), $type);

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
                        'items' => $items->get($team->id, collect())->map(fn (array $item) => $this->present($item))->values(),
                    ])->values(),
                ])->values(),
            'links'   => $teams->linkCollection(),
        ]);
    }

    /** Only what the row shows: no user or evidence model reaches the page. */
    private function present(array $item): array
    {
        ['type' => $type, 'model' => $model] = $item;

        $row = [
            'type'      => $type,
            'id'        => $model->id,
            'milestone' => $model->milestone?->label,
            'date'      => $item['at']?->format('d M Y'),
        ];

        return $row + match ($type) {
            ReviewType::Logbooks => $this->logbook($model),
            ReviewType::Deliverables => [
                'title'  => $model->title,
                'status' => $model->status,
                'href'   => route('deliverables.show', $model->id),
            ],
            ReviewType::Gates => ['href' => route('milestones.show', $model->milestone_id)],
        };
    }

    private function logbook(Logbook $logbook): array
    {
        return [
            'student'  => $logbook->user?->name,
            'week'     => $logbook->week,
            'hours'    => (float) $logbook->hours,
            'activity' => $logbook->activity,
            'evidences' => $logbook->evidences->map(fn ($evidence) => [
                'id'     => $evidence->id,
                'type'   => $evidence->type,
                'ref'    => $evidence->ref ?? $evidence->commit_hash,
                'status' => $evidence->verification_status,
            ])->values(),
        ];
    }
}
