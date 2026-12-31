<?php

namespace App\Http\Controllers;

use App\Http\Resources\User\UserPresenter;
use App\Enums\CommentStatus;
use App\Models\PblBlock;
use App\Models\Project;
use App\Models\ProjectComment;
use App\Services\ShowcaseService;
use App\Support\Access\Scope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class ShowcaseCurationController extends Controller
{
    public function __construct(private ShowcaseService $service) {}

    public function publish(Request $request, Project $project)
    {
        Gate::authorize('showcase.curate', $project);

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
        Gate::authorize('showcase.curate', $project);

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
        Gate::authorize('showcase.curate', $project);

        $this->service->unfeature($project);
        return back()->with('success', 'Proyek dihapus dari featured.');
    }

    public function pendingComments()
    {
        Gate::authorize('showcase.moderateAny');

        $termId = app(\App\Services\TermContext::class)->currentId();

        $comments = ProjectComment::where('status', CommentStatus::Pending)
            ->when($termId, fn ($q) => $q->forTerm($termId))
            ->unless(auth()->user()->isAdmin(), fn ($q) => $q->whereHas('project', fn ($p) => $p->whereIn('pbl_block_id', $this->curatedBlockIds())))
            ->with('project', 'user')
            ->latest()
            ->paginate(20);
        UserPresenter::for(auth()->user())->on($comments->getCollection(), 'user');

        return Inertia::render('Showcase/Moderation', ['comments' => $comments]);
    }

    public function approveComment(ProjectComment $projectComment)
    {
        Gate::authorize('showcase.moderate', $projectComment);

        $this->service->approveComment($projectComment);
        return back()->with('success', 'Komentar disetujui.');
    }

    public function rejectComment(ProjectComment $projectComment)
    {
        Gate::authorize('showcase.moderate', $projectComment);

        $this->service->rejectComment($projectComment);
        return back()->with('success', 'Komentar ditolak.');
    }

    /** Blocks the user coordinates or heads, for the queue query. */
    private function curatedBlockIds(): array
    {
        $scope = app(Scope::class);
        $user  = auth()->user();

        return PblBlock::all()
            ->filter(fn (PblBlock $block) => $scope->coordinates($user, $block) || $scope->headsProgram($user, $block))
            ->modelKeys();
    }
}
