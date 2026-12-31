<?php

namespace App\Http\Controllers;

use App\Enums\DefenseVerdict;
use App\Models\Defense;
use App\Models\Milestone;
use App\Models\Team;
use App\Services\DefenseService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class DefenseController extends Controller
{
    public function __construct(private DefenseService $service) {}

    public function show(Team $team, Milestone $milestone)
    {
        $defense = $team->defenses()
            ->where('milestone_id', $milestone->id)
            ->with('scores.panelist')
            ->first();

        return Inertia::render('Defense/Show', [
            'team'      => $team->load('project'),
            'milestone' => $milestone,
            'defense'   => $defense,
            'criteria'  => $this->service->criteria(),
            'members'   => $team->users()->get(),
        ]);
    }

    public function schedule(Request $request, Team $team, Milestone $milestone)
    {
        $request->validate([
            'scheduled_at'     => 'required|date',
            'location'         => 'nullable|string|max:255',
            'duration_minutes' => 'nullable|integer|min:15|max:300',
            'panel_user_ids'   => 'nullable|array',
            'panel_user_ids.*' => 'integer|exists:users,id',
        ]);

        try {
            $this->service->schedule($team, $milestone, $request->all());
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Jadwal sidang tersimpan.');
    }

    public function score(Request $request, Defense $defense)
    {
        $request->validate([
            'scores.presentation' => 'required|integer|between:1,4',
            'scores.q_and_a'      => 'required|integer|between:1,4',
            'scores.innovation'   => 'required|integer|between:1,4',
            'scores.impact'       => 'required|integer|between:1,4',
            'notes'               => 'nullable|string',
        ]);

        try {
            $this->service->submitScore(
                $defense,
                auth()->user(),
                $request->input('scores'),
                $request->input('notes')
            );
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Nilai panel tersimpan.');
    }

    public function verdict(Request $request, Defense $defense)
    {
        $request->validate([
            'verdict'       => ['required', Rule::enum(DefenseVerdict::class)],
            'verdict_notes' => 'nullable|string',
        ]);

        try {
            $this->service->setVerdict(
                $defense,
                $request->enum('verdict', DefenseVerdict::class),
                $request->input('verdict_notes')
            );
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Verdict sidang disimpan.');
    }
}
