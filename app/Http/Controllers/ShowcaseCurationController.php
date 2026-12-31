<?php

namespace App\Http\Controllers;

use App\Enums\CommentStatus;
use App\Models\Project;
use App\Models\ProjectComment;
use App\Services\ShowcaseService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ShowcaseCurationController extends Controller
{
    public function __construct(private ShowcaseService $service) {}

    public function publish(Request $request, Project $project)
    {
        $request->validate([
            'tagline'         => 'nullable|string|max:255',
            'cover_image_url' => 'nullable|url',
            'story'           => 'nullable|array',
        ]);

        try {
            $this->service->publish($project, $request->only(['tagline', 'cover_image_url', 'story']));
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Proyek berhasil dipublikasikan ke showcase.');
    }

    public function feature(Request $request, Project $project)
    {
        $request->validate(['feature_order' => 'nullable|integer|min:0']);

        try {
            $this->service->feature($project, $request->input('feature_order', 0));
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Proyek berhasil di-feature.');
    }

    public function unfeature(Project $project)
    {
        $this->service->unfeature($project);
        return back()->with('success', 'Proyek dihapus dari featured.');
    }

    public function pendingComments()
    {
        $termId = app(\App\Services\TermContext::class)->currentId();

        return Inertia::render('Showcase/Moderation', [
            'comments' => ProjectComment::where('status', CommentStatus::Pending)
                ->when($termId, fn ($q) => $q->forTerm($termId))
                ->with('project', 'user')
                ->latest()
                ->paginate(20),
        ]);
    }

    public function approveComment(ProjectComment $projectComment)
    {
        $this->service->approveComment($projectComment);
        return back()->with('success', 'Komentar disetujui.');
    }

    public function rejectComment(ProjectComment $projectComment)
    {
        $this->service->rejectComment($projectComment);
        return back()->with('success', 'Komentar ditolak.');
    }
}
