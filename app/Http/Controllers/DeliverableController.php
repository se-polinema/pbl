<?php

namespace App\Http\Controllers;

use App\Models\Deliverable;
use App\Models\Team;
use App\Services\DeliverableService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DeliverableController extends Controller
{
    public function __construct(private DeliverableService $service) {}

    public function index(Team $team)
    {
        $milestones = $team->block->milestones()
            ->with(['deliverables' => fn ($q) => $q->where('team_id', $team->id)])
            ->get();

        return Inertia::render('Deliverables/Index', [
            'team'       => $team->load('project'),
            'milestones' => $milestones,
        ]);
    }

    public function show(Deliverable $deliverable)
    {
        return Inertia::render('Deliverables/Show', [
            'deliverable' => $deliverable->load([
                'versions.submittedBy',
                'versions.reviewer',
                'revisionRequests.requestedBy',
                'assessments.rubric.course',
                'assessments.evaluator',
            ]),
            'team' => $deliverable->team->load('project'),
        ]);
    }

    public function store(Request $request, Team $team)
    {
        $data = $request->validate([
            'milestone_id' => ['required', 'integer', 'exists:milestones,id'],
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
        $data = $request->validate(['reason' => ['required', 'string']]);

        $this->service->requestRevision($deliverable, $request->user(), $data['reason']);

        return back()->with('success', 'Revision requested.');
    }

    public function accept(Request $request, Deliverable $deliverable)
    {
        $this->service->accept($deliverable, $request->user());

        return back()->with('success', 'Deliverable accepted.');
    }

    public function reject(Request $request, Deliverable $deliverable)
    {
        $data = $request->validate(['reason' => ['required', 'string']]);

        $this->service->reject($deliverable, $request->user(), $data['reason']);

        return back()->with('success', 'Deliverable rejected.');
    }
}
