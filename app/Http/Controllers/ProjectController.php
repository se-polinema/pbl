<?php

namespace App\Http\Controllers;

use App\Http\Resources\User\UserPresenter;
use App\Enums\BlockStatus;
use App\Enums\ProposalStatus;
use App\Http\Requests\ApproveProposalRequest;
use App\Http\Requests\ResubmitProposalRequest;
use App\Http\Requests\StoreProjectRequest;
use App\Models\PblBlock;
use App\Models\Project;
use App\Models\ProjectProposal;
use App\Models\User;
use Carbon\Carbon;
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
            $project->setAttribute('can', ['revise' => $this->mayRevise($request->user(), $project)]);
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

        $can = [
            'review' => $project->latestProposal !== null && Gate::allows('review', $project->latestProposal),
            'revise' => $this->mayRevise(auth()->user(), $project),
        ];

        // What was asked before, for the reviewer and the proposer.
        $proposal = $project->latestProposal;
        $revisions = $proposal !== null && ($can['review'] || $proposal->proposer_id === auth()->id())
            ? array_map(fn (array $revision) => [
                'notes' => $revision['notes'],
                'date'  => $revision['requested_at'] ? Carbon::parse($revision['requested_at'])->format('d M Y') : null,
            ], $proposal->metadata['revisions'] ?? [])
            : [];

        UserPresenter::for(auth()->user(), $project->pblBlock)
            ->on($project, 'proposedBy', 'mentor', 'proposals.proposer', 'proposals.reviewer');

        return Inertia::render('Projects/Show', [
            'project' => $project,
            'can'     => $can,
            'revisions' => $revisions,
        ]);
    }

    public function revise(Project $project): Response
    {
        $proposal = $project->latestProposal;
        abort_if($proposal === null, 403);
        Gate::authorize('revise', $proposal);

        return Inertia::render('Projects/Revise', [
            'project' => $project->only(['id', 'title']),
            'block'   => $project->pblBlock->only(['id', 'name']),
            'note'    => $proposal->reviewer_notes,
            'values'  => $proposal->only(['title', 'description', 'problem_statement', 'expected_outcome', 'industry_partner', 'mentor_name', 'mentor_contact'])
                + $project->only(['type', 'sharing_mode', 'max_team_size', 'max_teams']),
        ]);
    }

    public function resubmit(ResubmitProposalRequest $request, Project $project): \Illuminate\Http\RedirectResponse
    {
        $this->proposalService->resubmit($project->latestProposal, $request->validated());

        return redirect()->route('projects.show', $project)->with('success', 'Proposal submitted again.');
    }

    private function mayRevise(User $user, Project $project): bool
    {
        $proposal = $project->latestProposal;

        // Checked here first, so that a list asks the policy only for the rows it could allow.
        return $proposal !== null && $proposal->proposer_id === $user->id
            && $proposal->status === ProposalStatus::RevisionRequested
            && $user->can('revise', $proposal);
    }

    public function approve(ApproveProposalRequest $request, ProjectProposal $proposal): \Illuminate\Http\RedirectResponse
    {
        return $this->decide($proposal, $request->user(), ProposalStatus::Approved, $request->input('reviewer_notes'), 'Proposal approved.');
    }

    public function reject(ApproveProposalRequest $request, ProjectProposal $proposal): \Illuminate\Http\RedirectResponse
    {
        return $this->decide($proposal, $request->user(), ProposalStatus::Rejected, $request->input('reviewer_notes'), 'Proposal rejected.');
    }

    public function requestRevision(ApproveProposalRequest $request, ProjectProposal $proposal): \Illuminate\Http\RedirectResponse
    {
        // The proposer has to be told what to change.
        $notes = $request->validate(['reviewer_notes' => 'required|string'])['reviewer_notes'];

        return $this->decide($proposal, $request->user(), ProposalStatus::RevisionRequested, $notes, 'Revision requested.');
    }

    private function decide(ProjectProposal $proposal, User $reviewer, ProposalStatus $status, ?string $notes, string $done): \Illuminate\Http\RedirectResponse
    {
        try {
            $this->proposalService->review($proposal, $reviewer, $status, $notes);
        } catch (\DomainException $e) {
            return back()->withErrors(['proposal' => $e->getMessage()]);
        }

        return back()->with('success', $done);
    }
}
