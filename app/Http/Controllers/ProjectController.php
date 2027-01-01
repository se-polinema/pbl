<?php

namespace App\Http\Controllers;

use App\Http\Resources\User\UserPresenter;
use App\Enums\BlockStatus;
use App\Enums\ProposalStatus;
use App\Http\Requests\ApproveProposalRequest;
use App\Http\Requests\StoreProjectRequest;
use App\Models\PblBlock;
use App\Models\Project;
use App\Models\ProjectProposal;
use App\Services\ProposalService;
use App\Support\Access\Abilities;
use App\Support\Access\Scope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use App\Support\Uuid;

class ProjectController extends Controller
{
    public function __construct(private ProposalService $proposalService) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Project::class);

        $termId = app(\App\Services\TermContext::class)->currentId();

        $projects = Project::with(['pblBlock', 'proposedBy', 'latestProposal'])
            ->when($termId, fn ($q) => $q->forTerm($termId))
            ->tap(fn ($q) => app(Scope::class)->visibleProjects($q, $request->user()))
            ->latest()
            ->paginate(15);

        foreach ($projects as $project) {
            UserPresenter::for($request->user(), $project->pblBlock)->on($project, 'proposedBy');
        }

        return Inertia::render('Projects/Index', [
            'projects' => $projects,
            'can'      => Abilities::of(['create' => ['create', Project::class]]),
        ]);
    }

    public function create(Request $request): Response
    {
        $blockId = Uuid::orFail($request->query('block_id'));
        $block = $blockId ? PblBlock::with('blockCourses.course')->findOrFail($blockId) : null;

        $block ? Gate::authorize('propose', [Project::class, $block]) : Gate::authorize('create', Project::class);

        return Inertia::render('Projects/Create', [
            'block'  => $block,
            'blocks' => PblBlock::where('status', BlockStatus::Proposal)->get()
                ->filter(fn (PblBlock $candidate) => Gate::allows('propose', [Project::class, $candidate]))
                ->map->only(['id', 'name'])->values(),
        ]);
    }

    public function store(StoreProjectRequest $request): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validated();
        $block = PblBlock::findOrFail($validated['pbl_block_id']);

        $proposal = $this->proposalService->propose($block, $request->user(), $validated);

        return redirect()->route('projects.show', $proposal->project_id)
            ->with('success', 'Project proposal submitted.');
    }

    public function show(Project $project): Response
    {
        Gate::authorize('view', $project);

        $project->load([
            'pblBlock.studyProgram',
            'proposedBy',
            'mentor',
            'projectCourses.course',
            'proposals.proposer',
            'proposals.reviewer',
            'latestProposal',
        ]);

        $can = ['review' => $project->latestProposal !== null && Gate::allows('review', $project->latestProposal)];

        UserPresenter::for(auth()->user(), $project->pblBlock)
            ->on($project, 'proposedBy', 'mentor', 'proposals.proposer', 'proposals.reviewer');

        return Inertia::render('Projects/Show', [
            'project' => $project,
            'can'     => $can,
        ]);
    }

    public function approve(ApproveProposalRequest $request, ProjectProposal $proposal): \Illuminate\Http\RedirectResponse
    {
        $this->proposalService->approve($proposal, $request->user(), $request->input('reviewer_notes'));

        return back()->with('success', 'Proposal approved.');
    }

    public function reject(ApproveProposalRequest $request, ProjectProposal $proposal): \Illuminate\Http\RedirectResponse
    {
        $this->proposalService->review($proposal, $request->user(), ProposalStatus::Rejected, $request->input('reviewer_notes'));

        return back()->with('success', 'Proposal rejected.');
    }

    public function requestRevision(ApproveProposalRequest $request, ProjectProposal $proposal): \Illuminate\Http\RedirectResponse
    {
        // The proposer has to be told what to change.
        $notes = $request->validate(['reviewer_notes' => 'required|string'])['reviewer_notes'];

        $this->proposalService->review($proposal, $request->user(), ProposalStatus::RevisionRequested, $notes);

        return back()->with('success', 'Revision requested.');
    }
}
