<?php

namespace App\Http\Controllers;

use App\Support\TeamHub;
use App\Http\Resources\User\UserPresenter;
use App\Enums\ProjectStatus;
use App\Enums\TeamJoinMode;
use App\Enums\TeamStatus;
use App\Http\Requests\AssignMemberRequest;
use App\Http\Requests\AssignProjectRequest;
use App\Http\Requests\StoreTeamRequest;
use App\Models\Enrollment;
use App\Models\PblBlock;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use App\Services\TeamHistory;
use App\Services\TeamService;
use App\Support\Access\Abilities;
use App\Support\Access\Scope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use App\Support\Uuid;

class TeamController extends Controller
{
    public function __construct(private readonly TeamService $teamService) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Team::class);

        $user    = $request->user();
        $blockId = Uuid::orFail($request->query('block_id'));
        $termId  = app(\App\Services\TermContext::class)->currentId();

        $teams = Team::with(['block', 'project', 'leader.user'])
            // A direct block filter takes priority over the term filter.
            ->when($blockId, fn ($q) => $q->where('pbl_block_id', $blockId))
            ->when(! $blockId && $termId, fn ($q) => $q->forTerm($termId))
            ->tap(fn ($q) => app(Scope::class)->visibleTeams($q, $user))
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(function (Team $team) use ($user) {
                $team->setAttribute('can', [
                    'view' => $user->can('view', $team),
                    'join' => $user->can('join', $team) && ! app(Scope::class)->isTeamMember($user, $team)
                        && $this->teamService->acceptsClassOf($team, $user),
                ]);

                // Of other teams a student sees the name and the project title only (D17).
                if (! $team->can['view']) {
                    $team->unsetRelation('leader');
                    $team->setRelation('project', $team->project?->setVisible(['id', 'title']));
                }

                if ($team->relationLoaded('leader') && $team->leader) {
                    UserPresenter::for($user, $team->block, $team)->on($team->leader, 'user');
                }

                return $team;
            });

        // Without a block filter a student creates in the block they are enrolled in.
        $createBlock = PblBlock::find($blockId ?: Enrollment::where('user_id', $user->id)->latest('enrolled_at')->value('pbl_block_id'));

        return Inertia::render('Teams/Index', [
            'teams'         => $teams,
            'blockId'       => $blockId,
            'createBlockId' => $createBlock?->id,
            'can'           => ['create' => $createBlock !== null && $user->can('create', [Team::class, $createBlock])],
        ]);
    }

    public function create(Request $request): Response
    {
        $block = PblBlock::findOrFail(Uuid::orFail($request->query('block_id')));

        Gate::authorize('create', [Team::class, $block]);

        $projects = Project::where('pbl_block_id', $block->id)
            ->where('status', ProjectStatus::Approved)
            ->get(['id', 'title', 'sharing_mode', 'max_teams']);

        return Inertia::render('Teams/Create', [
            'block'    => $block,
            'projects' => $projects,
            'can'      => Abilities::of(['createAssigned' => ['create', [Team::class, $block, TeamJoinMode::LecturerAssign]]]),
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

    public function show(Team $team, TeamHistory $history): Response
    {
        Gate::authorize('view', $team);

        $team->load(['block', 'classGroup', 'project', 'members.user']);

        $user      = auth()->user();
        $presenter = UserPresenter::for($user, $team->block, $team);

        $members = $team->members->map(fn($m) => [
            'id'        => $m->id,
            'user'      => $presenter->present($m->user),
            'role'      => $m->role,
            'joined_at' => $m->joined_at,
            'can'       => ['remove' => $user->can('removeMember', [$team, $m->user])],
        ]);
        $presenter->on($team, 'members.user');

        $can = Abilities::of([
            'join'               => ['join', $team],
            'leave'              => ['leave', $team],
            'assignMember'       => ['assignMember', $team],
            'removeMember'       => ['removeMember', $team],
            'assignProject'      => ['assignProject', $team],
            'transferLeadership' => ['transferLeadership', $team],
        ]);
        $can['join'] = $can['join'] && $this->teamService->acceptsClassOf($team, $user);

        $forming = $team->status === TeamStatus::Forming;
        $candidates = $can['assignMember'] && $team->status !== TeamStatus::Completed ? $this->teamService->assignableStudents($team) : [];
        $memberIds = $team->members->pluck('user_id')->all();
        $shared = $history->shared([...$memberIds, ...array_column($candidates, 'value')]);

        return Inertia::render('Teams/Show', [
            'hub'        => TeamHub::for($user, $team, 'overview'),
            'team'       => $team,
            'members'    => $members,
            'can'        => $can,
            'candidates' => array_map(function (array $candidate) use ($history, $shared, $memberIds, $team) {
                $notes = $history->notes($shared, $candidate['value'], $memberIds, $team->id);

                return $notes === [] ? $candidate : $candidate + ['history' => $notes];
            }, $candidates),
            'together'   => $this->together($shared, $team, $user),
            'projects'   => $can['assignProject'] && $forming ? $this->teamService->assignableProjects($team) : [],
        ]);
    }

    /**
     * The earlier teams that members of this one shared. A student sees those
     * they were in themselves (PRD-17).
     */
    private function together(Collection $shared, Team $team, User $viewer): array
    {
        $members = $team->members->pluck('user_id')->flip();

        return $shared->except($team->id)
            ->filter(fn (array $earlier) => ! $viewer->isStudent() || isset($earlier['users'][$viewer->id]))
            ->map(fn (array $earlier) => [
                'team' => $earlier['team'],
                'term' => $earlier['term'],
                'members' => array_values(array_intersect_key($earlier['users'], $members->all())),
            ])
            ->filter(fn (array $earlier) => count($earlier['members']) > 1)
            ->values()
            ->all();
    }

    public function join(Team $team, Request $request): RedirectResponse
    {
        Gate::authorize('join', $team);

        try {
            $this->teamService->join($team, $request->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['team' => $e->getMessage()]);
        }

        return back()->with('success', 'Anda berhasil bergabung ke tim.');
    }

    public function leave(Team $team, Request $request): RedirectResponse
    {
        Gate::authorize('leave', $team);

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
            $this->teamService->assignMember($team, $student, $request->user(), $request->validated('reason'));
        } catch (\DomainException $e) {
            return back()->withErrors(['team' => $e->getMessage()]);
        }

        return back()->with('success', 'Anggota berhasil ditambahkan.');
    }

    public function removeMember(Request $request, Team $team, User $user): RedirectResponse
    {
        Gate::authorize('removeMember', [$team, $user]);

        // Once a team is past forming, staff say why membership changes (D19).
        $reason = $team->status === TeamStatus::Forming
            ? null
            : $request->validate(['reason' => ['required', 'string', 'max:500']])['reason'];

        try {
            $this->teamService->removeMember($team, $user);
        } catch (\DomainException $e) {
            return back()->withErrors(['team' => $e->getMessage()]);
        }

        if ($reason !== null) {
            activity()->performedOn($team)->causedBy($request->user())
                ->withProperties(['user_id' => $user->id, 'reason' => $reason])
                ->log('team member removed');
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
        Gate::authorize('transferLeadership', $team);

        $newLeader = User::findOrFail(Uuid::orFail($request->input('user_id')));

        try {
            $this->teamService->transferLeadership($team, $newLeader);
        } catch (\DomainException $e) {
            return back()->withErrors(['team' => $e->getMessage()]);
        }

        return back()->with('success', 'Kepemimpinan tim berhasil dipindahkan.');
    }
}
