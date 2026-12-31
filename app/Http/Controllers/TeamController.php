<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Http\Requests\AssignMemberRequest;
use App\Http\Requests\AssignProjectRequest;
use App\Http\Requests\StoreTeamRequest;
use App\Models\PblBlock;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use App\Services\TeamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    public function __construct(private readonly TeamService $teamService) {}

    public function index(Request $request): Response
    {
        $blockId = $request->query('block_id');
        $termId  = app(\App\Services\TermContext::class)->currentId();

        $teams = Team::with(['block', 'project', 'leader.user'])
            // A direct block filter takes priority over the term filter.
            ->when($blockId, fn ($q) => $q->where('pbl_block_id', $blockId))
            ->when(! $blockId && $termId, fn ($q) => $q->forTerm($termId))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Teams/Index', [
            'teams'   => $teams,
            'blockId' => $blockId,
        ]);
    }

    public function create(Request $request): Response
    {
        $block = PblBlock::findOrFail($request->query('block_id'));
        $projects = Project::where('pbl_block_id', $block->id)
            ->where('status', ProjectStatus::Approved)
            ->get(['id', 'title', 'sharing_mode', 'max_teams']);

        return Inertia::render('Teams/Create', [
            'block'    => $block,
            'projects' => $projects,
        ]);
    }

    public function store(StoreTeamRequest $request): RedirectResponse
    {
        $block = PblBlock::findOrFail($request->input('block_id'));

        try {
            $team = $this->teamService->create($block, $request->user(), $request->validated());
        } catch (\DomainException $e) {
            return back()->withErrors(['team' => $e->getMessage()]);
        }

        return redirect()->route('teams.show', $team)->with('success', 'Tim berhasil dibuat.');
    }

    public function show(Team $team): Response
    {
        $team->load(['block', 'project', 'members.user']);

        return Inertia::render('Teams/Show', [
            'team'    => $team,
            'members' => $team->members->map(fn($m) => [
                'id'        => $m->id,
                'user'      => $m->user->only(['id', 'name', 'nim']),
                'role'      => $m->role,
                'joined_at' => $m->joined_at,
            ]),
        ]);
    }

    public function join(Team $team, Request $request): RedirectResponse
    {
        try {
            $this->teamService->join($team, $request->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['team' => $e->getMessage()]);
        }

        return back()->with('success', 'Anda berhasil bergabung ke tim.');
    }

    public function leave(Team $team, Request $request): RedirectResponse
    {
        try {
            $this->teamService->removeMember($team, $request->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['team' => $e->getMessage()]);
        }

        return redirect()->route('teams.index')->with('success', 'Anda berhasil keluar dari tim.');
    }

    public function assignMember(Team $team, AssignMemberRequest $request): RedirectResponse
    {
        $student = User::findOrFail($request->input('user_id'));

        try {
            $this->teamService->assignMember($team, $student, $request->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['team' => $e->getMessage()]);
        }

        return back()->with('success', 'Anggota berhasil ditambahkan.');
    }

    public function removeMember(Team $team, User $user): RedirectResponse
    {
        try {
            $this->teamService->removeMember($team, $user);
        } catch (\DomainException $e) {
            return back()->withErrors(['team' => $e->getMessage()]);
        }

        return back()->with('success', 'Anggota berhasil dihapus dari tim.');
    }

    public function assignProject(Team $team, AssignProjectRequest $request): RedirectResponse
    {
        $project = Project::findOrFail($request->input('project_id'));

        try {
            $this->teamService->assignProject($team, $project);
        } catch (\DomainException $e) {
            return back()->withErrors(['team' => $e->getMessage()]);
        }

        return back()->with('success', 'Proyek berhasil ditetapkan ke tim.');
    }

    public function transferLeadership(Team $team, Request $request): RedirectResponse
    {
        $newLeader = User::findOrFail($request->input('user_id'));

        try {
            $this->teamService->transferLeadership($team, $newLeader);
        } catch (\DomainException $e) {
            return back()->withErrors(['team' => $e->getMessage()]);
        }

        return back()->with('success', 'Kepemimpinan tim berhasil dipindahkan.');
    }
}
