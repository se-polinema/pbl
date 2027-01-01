<?php

namespace App\Http\Controllers;

use App\Support\TeamHub;
use App\Models\PeerAssessment;
use App\Models\ExpoFeedback;
use App\Models\Defense;
use App\Http\Resources\User\UserPresenter;
use App\Models\ChecklistItem;
use App\Models\Milestone;
use App\Models\MilestoneFeedback;
use App\Models\MilestoneGate;
use App\Models\Team;
use App\Services\MilestoneService;
use App\Support\Access\Abilities;
use App\Support\Access\Scope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class MilestoneController extends Controller
{
    public function __construct(private MilestoneService $milestoneService) {}

    /** The milestones as one team meets them, with the pages each one leads to. */
    public function index(Request $request, Team $team)
    {
        Gate::authorize('view', $team);

        $user         = $request->user();
        $gates        = $team->gates()->get()->keyBy('milestone_id');
        $deliverables = $team->deliverables()->get()->keyBy('milestone_id');

        $milestones = Milestone::where('pbl_block_id', $team->pbl_block_id)->orderBy('sort_order')->get()
            ->map(function (Milestone $milestone) use ($team, $gates, $deliverables) {
                $defense = $milestone->is_defense;

                return [
                    'id'          => $milestone->id,
                    'label'       => $milestone->label,
                    'due'         => $milestone->due_date?->format('d M Y'),
                    'status'      => $milestone->status,
                    'gate'        => $gates->get($milestone->id)?->status,
                    'deliverable' => $deliverables->get($milestone->id)?->status,
                    'links'       => [
                        'milestone' => Gate::allows('view', $milestone) ? route('milestones.show', $milestone) : null,
                        'peer'      => Gate::allows('viewOwn', [PeerAssessment::class, $team]) ? route('peer-assessments.index', [$team, $milestone]) : null,
                        'defense'   => $defense && Gate::allows('view', [Defense::class, $team, $milestone]) ? route('defense.show', [$team, $milestone]) : null,
                        'expo'      => $defense && Gate::allows('viewAny', [ExpoFeedback::class, $team]) ? route('expo.show', $team) : null,
                    ],
                ];
            });

        return Inertia::render('Teams/Milestones', [
            'hub'        => TeamHub::for($user, $team, 'milestones'),
            'milestones' => $milestones,
        ]);
    }

    public function show(Milestone $milestone)
    {
        Gate::authorize('view', $milestone);

        $user  = auth()->user();
        $block = $milestone->pblBlock;

        $milestone->load([
            'gates.team',
            'gates.approvedBy',
            'template.items',
            'feedbacks.team',
            'feedbacks.givenBy',
        ]);

        $readsAll = app(Scope::class)->readsBlock($user, $block);
        $teams    = $block->teams()->with('members')
            ->when(! $readsAll, fn ($q) => $q->whereHas('members', fn ($m) => $m->where('user_id', $user->id)))
            ->get();

        // Students get only what concerns their own team (D17).
        if (! $readsAll) {
            $milestone->setRelation('gates', $milestone->gates->whereIn('team_id', $teams->modelKeys())->values());
            $milestone->setRelation('feedbacks', $milestone->feedbacks->whereIn('team_id', $teams->modelKeys())->values());
        }
        $milestone->unsetRelation('pblBlock');

        $checklistProgress = $teams->mapWithKeys(function ($team) use ($milestone) {
            return [$team->id => $this->milestoneService->checklistProgress($milestone, $team)];
        });

        // Per gate: a lecturer decides only for the teams of their classes.
        $milestone->gates->each(fn (MilestoneGate $gate) => $gate->setAttribute('can', ['decide' => Gate::allows('decide', $gate)]));

        $can = [
            'open'        => Gate::allows('open', $milestone),
            'close'       => Gate::allows('close', $milestone),
            'addFeedback' => Gate::allows('addFeedback', $milestone),
        ];

        // Gate and feedback authors are staff: students get their names only.
        UserPresenter::for($user, $block)->on($milestone, 'gates.approvedBy', 'feedbacks.givenBy');

        return Inertia::render('Milestones/Show', [
            'milestone'         => $milestone,
            'teams'             => $teams,
            'checklistProgress' => $checklistProgress,
            'can'               => $can,
        ]);
    }

    public function open(Request $request, Milestone $milestone)
    {
        Gate::authorize('open', $milestone);

        try {
            $this->milestoneService->openMilestone($milestone);
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Milestone dibuka.');
    }

    public function close(Request $request, Milestone $milestone)
    {
        Gate::authorize('close', $milestone);

        try {
            $this->milestoneService->closeMilestone($milestone);
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Milestone ditutup.');
    }

    public function approveGate(Request $request, MilestoneGate $gate)
    {
        Gate::authorize('decide', $gate);

        $data = $request->validate(['notes' => 'nullable|string']);

        try {
            $this->milestoneService->approveGate($gate, $request->user(), $data['notes'] ?? null);
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Gate disetujui.');
    }

    public function rejectGate(Request $request, MilestoneGate $gate)
    {
        Gate::authorize('decide', $gate);

        $data = $request->validate(['notes' => 'nullable|string']);

        try {
            $this->milestoneService->rejectGate($gate, $request->user(), $data['notes'] ?? null);
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Gate ditolak.');
    }

    public function toggleChecklist(Request $request, ChecklistItem $item)
    {
        $milestone = $item->template->milestone;

        Gate::authorize('toggleChecklist', $milestone);

        // Always the student's own team: the request body does not choose it.
        $team = Team::where('pbl_block_id', $milestone->pbl_block_id)
            ->whereHas('members', fn ($m) => $m->where('user_id', $request->user()->id))
            ->firstOrFail();

        $this->milestoneService->toggleChecklist($item, $team, $request->user());

        return back()->with('success', 'Checklist diperbarui.');
    }

    public function addFeedback(Request $request, Milestone $milestone)
    {
        Gate::authorize('addFeedback', $milestone);

        $data = $request->validate([
            'team_id' => 'bail|required|uuid|exists:teams,id',
            'content' => 'required|string',
        ]);

        $team = Team::where('pbl_block_id', $milestone->pbl_block_id)->findOrFail($data['team_id']);

        try {
            $this->milestoneService->addFeedback($milestone, $team, $request->user(), $data['content']);
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Feedback berhasil ditambahkan.');
    }

    public function acknowledgeFeedback(Request $request, MilestoneFeedback $feedback)
    {
        Gate::authorize('respond', $feedback);

        try {
            $this->milestoneService->acknowledgeFeedback($feedback, $request->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Feedback diakui.');
    }

    public function resolveFeedback(Request $request, MilestoneFeedback $feedback)
    {
        Gate::authorize('respond', $feedback);

        try {
            $this->milestoneService->resolveFeedback($feedback, $request->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Feedback diselesaikan.');
    }
}
