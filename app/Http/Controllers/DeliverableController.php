<?php

namespace App\Http\Controllers;

use App\Support\TeamHub;
use App\Http\Resources\User\UserPresenter;
use App\Models\Assessment;
use App\Models\Deliverable;
use App\Models\Team;
use App\Services\DeliverableService;
use App\Support\Access\Abilities;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class DeliverableController extends Controller
{
    public function __construct(private DeliverableService $service) {}

    public function index(Team $team)
    {
        Gate::authorize('viewAny', [Deliverable::class, $team]);

        $milestones = $team->block->milestones()
            ->with(['deliverables' => fn ($q) => $q->where('team_id', $team->id)])
            ->get();

        return Inertia::render('Deliverables/Index', [
            'hub' => TeamHub::for(auth()->user(), $team, 'deliverables'),
            'team'       => $team->load('project'),
            'milestones' => $milestones,
            'can'        => Abilities::of(['submit' => ['create', [Deliverable::class, $team]]]),
        ]);
    }

    public function show(Deliverable $deliverable)
    {
        Gate::authorize('view', $deliverable);

        $team        = $deliverable->team;
        $seesGrades  = Gate::allows('viewAny', [Assessment::class, $team]);

        $deliverable->load([
            'versions.submittedBy',
            'versions.reviewer',
            'revisionRequests.requestedBy',
        ]);
        $deliverable->setRelation('assessments', $seesGrades
            ? $deliverable->assessments()->with('rubric.course', 'evaluator')->get()
            : $deliverable->assessments()->getRelated()->newCollection());

        $can = Abilities::of(['review' => ['review', $deliverable]]);

        UserPresenter::for(auth()->user(), $team->block, $team)->on(
            $deliverable,
            'versions.submittedBy', 'versions.reviewer', 'revisionRequests.requestedBy', 'assessments.evaluator',
        );

        return Inertia::render('Deliverables/Show', [
            'hub' => TeamHub::for(auth()->user(), $team, 'deliverables'),
            'deliverable' => $deliverable,
            'team'        => $team->load('project'),
            'can'         => $can,
        ]);
    }

    public function store(Request $request, Team $team)
    {
        Gate::authorize('create', [Deliverable::class, $team]);

        $data = $request->validate([
            'milestone_id' => ['bail', 'required', 'uuid', 'exists:milestones,id'],
            'title'        => ['required', 'string', 'max:255'],
            'description'  => ['nullable', 'string'],
            'notes'        => ['nullable', 'string'],
        ]);

        $milestone = $team->block->milestones()->findOrFail($data['milestone_id']);

        $deliverable = $this->service->submit($team, $milestone, $request->user(), $data);

        return redirect()->route('deliverables.show', $deliverable)
            ->with('success', 'Deliverable submitted successfully.');
    }

    public function requestRevision(Request $request, Deliverable $deliverable)
    {
        Gate::authorize('review', $deliverable);

        $data = $request->validate(['reason' => ['required', 'string']]);

        $this->service->requestRevision($deliverable, $request->user(), $data['reason']);

        return back()->with('success', 'Revision requested.');
    }

    public function accept(Request $request, Deliverable $deliverable)
    {
        Gate::authorize('review', $deliverable);

        $this->service->accept($deliverable, $request->user());

        return back()->with('success', 'Deliverable accepted.');
    }

    public function reject(Request $request, Deliverable $deliverable)
    {
        Gate::authorize('review', $deliverable);

        $data = $request->validate(['reason' => ['required', 'string']]);

        $this->service->reject($deliverable, $request->user(), $data['reason']);

        return back()->with('success', 'Deliverable rejected.');
    }
}
