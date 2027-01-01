<?php

namespace App\Http\Controllers;

use App\Support\TeamHub;
use App\Models\OriginalityCheck;
use App\Models\Team;
use App\Services\OriginalityService;
use App\Support\Access\Abilities;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use App\Support\Uuid;

class OriginalityController extends Controller
{
    public function __construct(private OriginalityService $service) {}

    public function show(Team $team)
    {
        Gate::authorize('viewAny', [OriginalityCheck::class, $team]);

        return Inertia::render('Originality/Show', [
            'hub' => TeamHub::for(auth()->user(), $team, 'deliverables'),
            'team'   => $team->load('project'),
            'checks' => $team->originalityChecks()->latest()->get(),
            'latest' => $this->service->latestCheck($team),
            'can'    => Abilities::of(['submit' => ['create', [OriginalityCheck::class, $team]]]),
        ]);
    }

    public function submit(Request $request, Team $team)
    {
        Gate::authorize('create', [OriginalityCheck::class, $team]);

        $deliverable = null;
        if ($deliverableId = Uuid::orFail($request->input('deliverable_id'))) {
            $deliverable = $team->deliverables()->findOrFail($deliverableId);
        }

        $check = $this->service->submitCheck($team, $deliverable);

        return back()->with('success', 'Originality check submitted (ID: ' . $check->id . ').');
    }

    public function poll(Team $team, OriginalityCheck $originalityCheck)
    {
        Gate::authorize('update', $originalityCheck);

        $check = $this->service->pollCheck($originalityCheck);

        return back()->with('success', 'Status: ' . $check->status->value . ($check->score !== null ? ' | Score: ' . $check->score . '%' : ''));
    }
}
