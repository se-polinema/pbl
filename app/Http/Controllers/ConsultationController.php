<?php

namespace App\Http\Controllers;

use App\Models\Consultation;
use App\Models\Milestone;
use App\Models\Team;
use App\Services\ConsultationService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ConsultationController extends Controller
{
    public function __construct(private ConsultationService $consultationService) {}

    public function index(Request $request, Team $team)
    {
        $consultations = $team->consultations()->with('lecturer', 'milestone')->latest('scheduled_at')->get();
        $milestones    = Milestone::where('pbl_block_id', $team->pbl_block_id)->orderBy('sort_order')->get();

        return Inertia::render('Consultations/Index', [
            'team'          => $team->load('project'),
            'consultations' => $consultations,
            'milestones'    => $milestones,
        ]);
    }

    public function store(Request $request, Team $team)
    {
        $data = $request->validate([
            'milestone_id' => 'required|exists:milestones,id',
            'scheduled_at' => 'required|date',
            'topic'        => 'required|string|max:255',
        ]);

        $milestone = Milestone::findOrFail($data['milestone_id']);
        $this->consultationService->schedule($team, $request->user(), $milestone, $data);

        return back()->with('success', 'Consultation scheduled.');
    }

    public function markHeld(Request $request, Consultation $consultation)
    {
        $data = $request->validate([
            'held_at'          => 'nullable|date',
            'duration_minutes' => 'nullable|integer|min:1',
            'notes'            => 'nullable|string',
            'action_items'     => 'nullable|array',
        ]);

        $this->consultationService->markHeld($consultation, $data);

        return back()->with('success', 'Consultation marked as held.');
    }

    public function cancel(Consultation $consultation)
    {
        $this->consultationService->cancel($consultation);
        return back()->with('success', 'Consultation cancelled.');
    }
}
