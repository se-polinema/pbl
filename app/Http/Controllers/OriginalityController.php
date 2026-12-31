<?php

namespace App\Http\Controllers;

use App\Models\OriginalityCheck;
use App\Models\Team;
use App\Services\OriginalityService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class OriginalityController extends Controller
{
    public function __construct(private OriginalityService $service) {}

    public function show(Team $team)
    {
        return Inertia::render('Originality/Show', [
            'team'   => $team->load('project'),
            'checks' => $team->originalityChecks()->latest()->get(),
            'latest' => $this->service->latestCheck($team),
        ]);
    }

    public function submit(Request $request, Team $team)
    {
        $deliverable = null;
        if ($request->deliverable_id) {
            $deliverable = \App\Models\Deliverable::findOrFail($request->deliverable_id);
        }

        $check = $this->service->submitCheck($team, $deliverable);

        return back()->with('success', 'Originality check submitted (ID: ' . $check->id . ').');
    }

    public function poll(Team $team, OriginalityCheck $check)
    {
        $check = $this->service->pollCheck($check);

        return back()->with('success', 'Status: ' . $check->status->value . ($check->score !== null ? ' | Score: ' . $check->score . '%' : ''));
    }
}
