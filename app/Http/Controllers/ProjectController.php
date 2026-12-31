<?php

namespace App\Http\Controllers;

use App\Enums\BlockStatus;
use App\Http\Requests\ApproveProposalRequest;
use App\Http\Requests\StoreProjectRequest;
use App\Models\PblBlock;
use App\Models\Project;
use App\Models\ProjectProposal;
use App\Services\ProposalService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function __construct(private ProposalService $proposalService) {}

    public function index(Request $request): Response
    {
        $termId = app(\App\Services\TermContext::class)->currentId();

        $projects = Project::with(['pblBlock', 'proposedBy', 'latestProposal'])
            ->when($termId, fn ($q) => $q->forTerm($termId))
            ->latest()
            ->paginate(15);

        return Inertia::render('Projects/Index', [
            'projects' => $projects,
        ]);
    }

    public function create(Request $request): Response
    {
        $blockId = $request->query('block_id');
        $block = $blockId ? PblBlock::with('blockCourses.course')->findOrFail($blockId) : null;

        return Inertia::render('Projects/Create', [
            'block'  => $block,
            'blocks' => PblBlock::where('status', BlockStatus::Proposal)->get(['id', 'name']),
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
        $project->load([
            'pblBlock.studyProgram',
            'proposedBy',
            'mentor',
            'projectCourses.course',
            'proposals.proposer',
            'proposals.reviewer',
            'latestProposal',
        ]);

        return Inertia::render('Projects/Show', [
            'project' => $project,
        ]);
    }

    public function approve(ApproveProposalRequest $request, ProjectProposal $proposal): \Illuminate\Http\RedirectResponse
    {
        $this->proposalService->approve($proposal, $request->user(), $request->input('reviewer_notes'));

        return back()->with('success', 'Proposal approved.');
    }

    public function reject(ApproveProposalRequest $request, ProjectProposal $proposal): \Illuminate\Http\RedirectResponse
    {
        $this->proposalService->review($proposal, $request->user(), 'rejected', $request->input('reviewer_notes'));

        return back()->with('success', 'Proposal rejected.');
    }
}
