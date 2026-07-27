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
        $request->validate([
            'body'         => 'required|string|max:1000',
            'visitor_name' => 'nullable|string|max:100',
        ]);

        try {
            $this->service->submitComment(
                $project,
                $request->input('body'),
                $request->input('visitor_name'),
                auth()->user()
            );
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Komentar Anda sedang menunggu moderasi. Terima kasih!');
    }
}
