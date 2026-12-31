<?php

namespace App\Http\Controllers;

use App\Enums\EvidenceType;
use App\Models\Logbook;
use App\Models\Milestone;
use App\Models\Team;
use App\Services\EvidenceVerifier;
use App\Services\LogbookService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class LogbookController extends Controller
{
    public function __construct(
        private LogbookService $logbookService,
        private EvidenceVerifier $verifier,
    ) {}

    public function index(Request $request, Team $team)
    {
        $logbooks   = $team->logbooks()->with('evidences', 'user', 'milestone')->latest()->paginate(20);
        $milestones = Milestone::where('pbl_block_id', $team->pbl_block_id)->orderBy('sort_order')->get();

        return Inertia::render('Logbook/Index', [
            'team'       => $team->load('project'),
            'logbooks'   => $logbooks,
            'milestones' => $milestones,
        ]);
    }

    public function store(Request $request, Team $team)
    {
        $data = $request->validate([
            'milestone_id' => 'required|exists:milestones,id',
            'week'         => 'required|integer|min:1|max:16',
            'activity'     => 'required|string',
            'hours'        => 'required|numeric|min:0.5|max:24',
        ]);

        $milestone = Milestone::findOrFail($data['milestone_id']);
        $this->logbookService->create($team, $request->user(), $milestone, $data);

        return back()->with('success', 'Logbook entry created.');
    }

    public function addEvidence(Request $request, Logbook $logbook)
    {
        $data = $request->validate([
            'type'        => ['required', Rule::enum(EvidenceType::class)],
            'ref'         => 'nullable|string',
            'commit_hash' => 'nullable|string|size:40',
            'provider'    => 'nullable|string',
        ]);

        $this->logbookService->addEvidence($logbook, $data);

        return back()->with('success', 'Evidence added.');
    }

    public function submit(Request $request, Logbook $logbook)
    {
        $this->logbookService->submit($logbook, $this->verifier);
        return back()->with('success', 'Logbook submitted.');
    }

    public function verify(Request $request, Logbook $logbook)
    {
        $this->logbookService->verify($logbook, $request->user());
        return back()->with('success', 'Logbook verified.');
    }

    public function reject(Request $request, Logbook $logbook)
    {
        $data = $request->validate(['reason' => 'required|string']);
        $this->logbookService->reject($logbook, $request->user(), $data['reason']);
        return back()->with('success', 'Logbook rejected.');
    }
}
