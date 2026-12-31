<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\ShowcaseService;
use Illuminate\Http\Request;

class ProjectFollowController extends Controller
{
    public function __construct(private ShowcaseService $service) {}

    public function store(Request $request, Project $project)
    {
        // Private projects are not revealed to exist (AUTH-8).
        abort_unless($project->isPublic(), 404);

        try {
            $this->service->follow($project, $request->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Anda mengikuti proyek ini.');
    }

    public function destroy(Request $request, Project $project)
    {
        $this->service->unfollow($project, $request->user());
        return back()->with('success', 'Anda berhenti mengikuti proyek ini.');
    }
}
