<?php

namespace App\Http\Controllers;

use App\Support\TeamHub;
use App\Http\Requests\ScheduleDefenseRequest;
use App\Http\Resources\User\UserPresenter;
use App\Enums\DefenseVerdict;
use App\Models\Defense;
use App\Models\Milestone;
use App\Models\Team;
use App\Services\DefenseService;
use App\Support\Access\Abilities;
use App\Support\Access\Scope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class DefenseController extends Controller
{
    public function __construct(private DefenseService $service) {}

    public function show(Team $team, Milestone $milestone)
    {
        Gate::authorize('view', [Defense::class, $team, $milestone]);

        $defense = $team->defenses()
            ->where('milestone_id', $milestone->id)
            ->with('scores.panelist')
            ->first();

        $average = $defense?->scores->isNotEmpty() ? round((float) $defense->scores->avg('total_score'), 2) : null;

        // Students see the verdict, and their total after release; never the panel (D18).
        if ($defense && ! Gate::allows('viewPanel', [Defense::class, $team])) {
            $defense->setRelation('scores', $defense->scores->take(0));
            $defense->makeHidden('panel_user_ids');

            if (! app(Scope::class)->gradesReleased($team->block)) {
                $average = null;
            }
        }

        $can = [
            'schedule' => Gate::allows('schedule', [Defense::class, $team]),
            'score'    => $defense !== null && Gate::allows('score', $defense),
            'verdict'  => $defense !== null && Gate::allows('verdict', $defense),
        ];

        $presenter = UserPresenter::for(auth()->user(), $team->block, $team);
        $presenter->on($defense?->scores, 'panelist');

        return Inertia::render('Defense/Show', [
            'hub' => TeamHub::for(auth()->user(), $team, 'milestones'),
            'team'         => $team->load('project'),
            'milestone'    => $milestone,
            'defense'      => $defense,
            'averageScore' => $average,
            'criteria'     => $this->service->criteria(),
            'members'      => $presenter->many($team->users()->get()),
            'can'          => $can,
        ]);
    }

    public function schedule(ScheduleDefenseRequest $request, Team $team, Milestone $milestone)
    {
        try {
            $this->service->schedule($team, $milestone, $request->validated());
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Jadwal sidang tersimpan.');
    }

    public function score(Request $request, Defense $defense)
    {
        Gate::authorize('score', $defense);

        $data = $request->validate([
            'scores'              => 'required|array:presentation,q_and_a,innovation,impact',
            'scores.presentation' => 'required|integer|between:1,4',
            'scores.q_and_a'      => 'required|integer|between:1,4',
            'scores.innovation'   => 'required|integer|between:1,4',
            'scores.impact'       => 'required|integer|between:1,4',
            'notes'               => 'nullable|string|max:5000',
        ]);

        try {
            $this->service->submitScore(
                $defense,
                auth()->user(),
                $data['scores'],
                $data['notes'] ?? null
            );
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Nilai panel tersimpan.');
    }

    public function verdict(Request $request, Defense $defense)
    {
        Gate::authorize('verdict', $defense);

        $request->validate([
            'verdict'       => ['required', Rule::enum(DefenseVerdict::class)],
            'verdict_notes' => 'nullable|string|max:5000',
        ]);

        try {
            $this->service->setVerdict(
                $defense,
                $request->enum('verdict', DefenseVerdict::class),
                $request->input('verdict_notes')
            );
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Verdict sidang disimpan.');
    }
}
