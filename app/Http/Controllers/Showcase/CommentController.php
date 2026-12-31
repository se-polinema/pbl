<?php

namespace App\Http\Controllers\Showcase;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\ShowcaseService;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function __construct(private ShowcaseService $service) {}

    public function store(Request $request, Project $project)
    {
        // Private projects are not revealed to exist (AUTH-8).
        abort_unless($project->isPublic(), 404);

        $request->validate([
            'body'         => 'required|string|max:1000',
        ]);

        try {
            $this->service->submitComment(
                $project,
                $request->input('body'),
                null,
                $request->user()
            );
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Komentar Anda sedang menunggu moderasi. Terima kasih!');
    }
}
