<?php

namespace App\Http\Controllers;

use App\Models\ChecklistItem;
use App\Models\Milestone;
use App\Models\MilestoneFeedback;
use App\Models\MilestoneGate;
use App\Services\MilestoneService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class MilestoneController extends Controller
{
    public function __construct(private MilestoneService $milestoneService) {}

    public function show(Milestone $milestone)
    {
        $milestone->load([
            'pblBlock.teams.members',
            'gates.team',
            'gates.approvedBy',
            'template.items',
            'feedbacks.team',
            'feedbacks.givenBy',
        ]);

        $teams = $milestone->pblBlock->teams;

        $checklistProgress = $teams->mapWithKeys(function ($team) use ($milestone) {
            return [$team->id => $this->milestoneService->checklistProgress($milestone, $team)];
        });

        return Inertia::render('Milestones/Show', [
            'milestone'         => $milestone,
            'teams'             => $teams,
            'checklistProgress' => $checklistProgress,
        ]);
    }

    public function open(Request $request, Milestone $milestone)
    {
        try {
            $this->milestoneService->openMilestone($milestone);
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Milestone dibuka.');
    }

    public function close(Request $request, Milestone $milestone)
    {
        try {
            $this->milestoneService->closeMilestone($milestone);
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Milestone ditutup.');
    }

    public function approveGate(Request $request, MilestoneGate $gate)
    {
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
        $data = $request->validate(['team_id' => 'required|exists:teams,id']);

        $team = \App\Models\Team::findOrFail($data['team_id']);
        $this->milestoneService->toggleChecklist($item, $team, $request->user());

        return back()->with('success', 'Checklist diperbarui.');
    }

    public function addFeedback(Request $request, Milestone $milestone)
    {
        $data = $request->validate([
            'team_id' => 'required|exists:teams,id',
            'content' => 'required|string',
        ]);

        $team = \App\Models\Team::findOrFail($data['team_id']);

        try {
            $this->milestoneService->addFeedback($milestone, $team, $request->user(), $data['content']);
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Feedback berhasil ditambahkan.');
    }

    public function acknowledgeFeedback(Request $request, MilestoneFeedback $feedback)
    {
        try {
            $this->milestoneService->acknowledgeFeedback($feedback, $request->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Feedback diakui.');
    }

    public function resolveFeedback(Request $request, MilestoneFeedback $feedback)
    {
        try {
            $this->milestoneService->resolveFeedback($feedback, $request->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Feedback diselesaikan.');
    }
}
