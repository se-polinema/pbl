<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalType;
use App\Models\TeamMember;
use App\Services\ApprovalQueue;
use App\Services\TeamHistory;
use App\Support\Uuid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ApprovalController extends Controller
{
    public function index(Request $request, ApprovalQueue $queue, TeamHistory $history): Response
    {
        Gate::authorize('approvals.viewAny');

        $user = $request->user();
        // An unknown type in an old link shows everything.
        $type = ApprovalType::tryFrom($request->string('type')->toString());
        $classId = Uuid::orFail($request->query('class'));

        $items = $queue->page($user, $type, $classId, $request->integer('page', 1), $request->url())->withQueryString();

        return Inertia::render('Approvals/Index', [
            'filters' => ['type' => $type, 'class' => $classId],
            'counts'  => $queue->counts($user),
            'classes' => $queue->classes($user, $type),
            'items'   => $this->withHistory($items->items(), $history),
            'links'   => $items->linkCollection(),
        ]);
    }

    /**
     * Beside each team offered to a student without one, who of it they worked
     * with before. Done for the page shown only, not for the menu count.
     */
    private function withHistory(array $items, TeamHistory $history): array
    {
        $students = collect($items)->where('type', ApprovalType::Students);
        $teamIds = $students->flatMap(fn (array $item) => array_column($item['teams'], 'value'))->unique();

        if ($teamIds->isEmpty()) {
            return $items;
        }

        $members = TeamMember::whereIn('team_id', $teamIds)->toBase()->get(['team_id', 'user_id'])->groupBy('team_id')
            ->map(fn ($rows) => $rows->pluck('user_id')->all());
        $shared = $history->shared($members->flatten()->concat($students->pluck('userId'))->unique()->values()->all());

        return array_map(function (array $item) use ($members, $shared, $history) {
            if ($item['type'] === ApprovalType::Students) {
                $item['teams'] = array_map(function (array $team) use ($item, $members, $shared, $history) {
                    $notes = $history->notes($shared, $item['userId'], $members->get($team['value'], []), $team['value']);

                    return $notes === [] ? $team : $team + ['history' => $notes];
                }, $item['teams']);
            }

            return $item;
        }, $items);
    }
}
