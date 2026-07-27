<?php

namespace App\Http\Controllers\Showcase;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\ShowcaseService;
use Illuminate\Http\Request;

class ClapController extends Controller
{
    public function __construct(private ShowcaseService $service) {}

    public function store(Request $request, Project $project)
    {
        try {
            $count = $this->service->clap($project, $request->ip() ?? '0.0.0.0');
            return response()->json([
                'clap_count' => $count,
                'total'      => $project->fresh()->showcase?->clap_count,
            ]);
        } catch (\DomainException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }
}
