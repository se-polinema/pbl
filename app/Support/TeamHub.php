<?php

namespace App\Support;

use App\Models\Assessment;
use App\Models\Consultation;
use App\Models\Contribution;
use App\Models\Deliverable;
use App\Models\Logbook;
use App\Models\OriginalityCheck;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * The header and tabs of a team's pages. A page is listed only when the policy
 * that guards it lets the viewer in, and a tab only when it has a page.
 */
class TeamHub
{
    /** @param string $tab the tab the current page belongs to */
    public static function for(User $user, Team $team, string $tab): array
    {
        $team->loadMissing(['block', 'classGroup', 'project']);
        $gate = Gate::forUser($user);

        $tabs = [
            'overview' => ['Overview', [
                ['Overview', 'teams.show', 'view', $team],
            ]],
            'logbook' => ['Logbook', [
                ['Logbook', 'logbooks.index', 'viewAny', [Logbook::class, $team]],
            ]],
            'tasks' => ['Tasks', [
                ['Tasks', 'tasks.index', 'viewAny', [Task::class, $team]],
            ]],
            'milestones' => ['Milestones', [
                ['Milestones', 'milestones.index', 'view', $team],
            ]],
            'deliverables' => ['Deliverables', [
                ['Submissions', 'deliverables.index', 'viewAny', [Deliverable::class, $team]],
                ['Originality check', 'originality.show', 'viewAny', [OriginalityCheck::class, $team]],
            ]],
            'consultations' => ['Consultations', [
                ['Consultations', 'consultations.index', 'viewAny', [Consultation::class, $team]],
            ]],
            'assessment' => ['Assessment', [
                ['Grades', 'assessments.show', 'viewAny', [Assessment::class, $team]],
                ['Attainment', 'assessments.attainments', 'viewAny', [Assessment::class, $team]],
                ['Contributions', 'contributions.show', 'viewAny', [Contribution::class, $team]],
            ]],
        ];

        return [
            'tab'  => $tab,
            'team' => [
                'name'    => $team->name,
                'class'   => $team->classGroup?->name,
                'project' => $team->project?->title,
                'status'  => $team->status,
            ],
            'tabs' => collect($tabs)->map(function (array $entry, string $key) use ($gate, $team) {
                [$label, $candidates] = $entry;
                $pages = collect($candidates)
                    ->filter(fn (array $page) => $gate->allows($page[2], $page[3]))
                    ->map(fn (array $page) => ['label' => $page[0], 'href' => route($page[1], $team)])
                    ->values();

                return $pages->isEmpty() ? null : ['key' => $key, 'label' => $label, 'href' => $pages[0]['href'], 'pages' => $pages->all()];
            })->filter()->values()->all(),
        ];
    }
}
