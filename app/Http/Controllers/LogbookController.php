<?php

namespace App\Http\Controllers;

use App\Support\TeamHub;
use App\Http\Resources\User\UserPresenter;
use App\Enums\EvidenceType;
use App\Models\Logbook;
use App\Models\Milestone;
use App\Models\Team;
use App\Services\LogbookService;
use App\Support\Access\Abilities;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class LogbookController extends Controller
{
    public function __construct(private LogbookService $logbookService) {}

    public function index(Request $request, Team $team)
    {
        Gate::authorize('viewAny', [Logbook::class, $team]);

        $user    = $request->user();
        $seesAll = Gate::allows('viewAll', [Logbook::class, $team]);

        $logbooks = $team->logbooks()->with('evidences', 'user', 'milestone')
            ->when(! $seesAll, fn ($q) => $q->where('user_id', $user->id))
            ->latest()
            ->paginate(20)
            ->through(fn (Logbook $logbook) => $logbook->setAttribute('can', Abilities::of([
                'update' => ['update', $logbook],
                'review' => ['review', $logbook],
            ])));

        // Of teammates' weeks a student sees the status only (D49).
        $teammateStatuses = $seesAll ? [] : $team->logbooks()->with('user')
            ->where('user_id', '!=', $user->id)
            ->orderByDesc('week')
            ->get()
            ->map(fn (Logbook $logbook) => [
                'user_id' => $logbook->user_id,
                'name'    => $logbook->user?->name,
                'week'    => $logbook->week,
                'status'  => $logbook->status,
            ])->values();

        $milestones = Milestone::where('pbl_block_id', $team->pbl_block_id)->orderBy('sort_order')->get();

        UserPresenter::for($user, $team->block, $team)->on($logbooks->getCollection(), 'user');

        return Inertia::render('Logbook/Index', [
            'hub' => TeamHub::for(auth()->user(), $team, 'logbook'),
            'team'             => $team->load('project'),
            'logbooks'         => $logbooks,
            'teammateStatuses' => $teammateStatuses,
            'milestones'       => $milestones,
            'can'              => Abilities::of(['create' => ['create', [Logbook::class, $team]]]),
        ]);
    }

    public function store(Request $request, Team $team)
    {
        Gate::authorize('create', [Logbook::class, $team]);

        $data = $request->validate([
            'milestone_id' => 'bail|required|uuid',
            'week'         => 'required|integer|min:1|max:16',
            'activity'     => 'required|string',
            'hours'        => 'required|numeric|min:0.5|max:24',
        ]);

        $milestone = $team->block->milestones()->findOrFail($data['milestone_id']);
        $this->logbookService->create($team, $request->user(), $milestone, $data);

        return back()->with('success', 'Logbook entry created.');
    }

    public function addEvidence(Request $request, Logbook $logbook)
    {
        Gate::authorize('update', $logbook);

        $data = $request->validate([
            'type'        => ['required', Rule::enum(EvidenceType::class)],
            'ref'         => 'nullable|string',
            'commit_hash' => ['nullable', 'string', 'size:40', 'regex:/^[0-9a-fA-F]+$/'],
            'provider'    => 'nullable|string',
        ]);

        try {
            $this->logbookService->addEvidence($logbook, $data);
        } catch (\DomainException $e) {
            return back()->withErrors(['logbook' => $e->getMessage()]);
        }

        return back()->with('success', 'Evidence added.');
    }

    public function submit(Request $request, Logbook $logbook)
    {
        Gate::authorize('update', $logbook);

        try {
            $this->logbookService->submit($logbook);
        } catch (\DomainException $e) {
            return back()->withErrors(['logbook' => $e->getMessage()]);
        }

        return back()->with('success', 'Logbook submitted.');
    }

    public function verify(Request $request, Logbook $logbook)
    {
        Gate::authorize('review', $logbook);

        // Another lecturer of the class may have decided it meanwhile.
        try {
            $this->logbookService->verify($logbook, $request->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['logbook' => $e->getMessage()]);
        }

        return back()->with('success', 'Logbook verified.');
    }

    public function reject(Request $request, Logbook $logbook)
    {
        Gate::authorize('review', $logbook);

        $data = $request->validate(['reason' => 'required|string']);
        try {
            $this->logbookService->reject($logbook, $request->user(), $data['reason']);
        } catch (\DomainException $e) {
            return back()->withErrors(['logbook' => $e->getMessage()]);
        }

        return back()->with('success', 'Logbook rejected.');
    }
}
