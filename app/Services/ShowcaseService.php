<?php

namespace App\Services;

use App\Enums\CommentStatus;
use App\Enums\ProjectStatus;
use App\Enums\ProjectVisibility;
use App\Models\Project;
use App\Models\ProjectClap;
use App\Models\ProjectComment;
use App\Models\ProjectFollow;
use App\Models\ProjectShowcase;
use App\Models\User;
use App\Support\Like;
use Illuminate\Support\Facades\DB;

class ShowcaseService
{
    private const MAX_CLAPS_PER_IP = 50;

    public function publish(Project $project, array $showcaseData = []): ProjectShowcase
    {
        if (! in_array($project->status, [ProjectStatus::Approved, ProjectStatus::Active, ProjectStatus::Completed])) {
            throw new \DomainException('Only approved or completed projects can be published.');
        }

        $project->update(['visibility' => ProjectVisibility::Public]);

        return ProjectShowcase::updateOrCreate(
            ['project_id' => $project->id],
            array_merge(['published_at' => now()], $showcaseData)
        );
    }

    public function feature(Project $project, int $order = 0): void
    {
        if (! $project->isPublic()) {
            throw new \DomainException('Project must be published before featuring.');
        }

        $project->update(['visibility' => ProjectVisibility::Featured]);

        ProjectShowcase::updateOrCreate(
            ['project_id' => $project->id],
            ['featured_at' => now(), 'feature_order' => $order]
        );
    }

    public function unfeature(Project $project): void
    {
        $project->update(['visibility' => ProjectVisibility::Public]);
        $project->showcase?->update(['featured_at' => null, 'feature_order' => null]);
    }

    public function recordView(Project $project): void
    {
        if ($project->showcase) {
            DB::table('project_showcases')
                ->where('project_id', $project->id)
                ->increment('view_count');
        }
    }

    public function clap(Project $project, string $ip): int
    {
        if (! $project->isPublic()) {
            throw new \DomainException('Cannot clap for a private project.');
        }

        $ipHash = hash('sha256', $ip);
        $clap   = ProjectClap::firstOrNew(['project_id' => $project->id, 'ip_hash' => $ipHash]);

        if ($clap->exists && $clap->clap_count >= self::MAX_CLAPS_PER_IP) {
            throw new \DomainException('Clap limit reached for this project.');
        }

        if ($clap->exists) {
            $clap->increment('clap_count');
            $clap->update(['last_clapped_at' => now()]);
        } else {
            $clap->clap_count      = 1;
            $clap->last_clapped_at = now();
            $clap->save();
        }

        DB::table('project_showcases')
            ->where('project_id', $project->id)
            ->increment('clap_count');

        return $clap->fresh()->clap_count;
    }

    public function submitComment(Project $project, string $body, ?string $visitorName = null, ?User $user = null): ProjectComment
    {
        if (! $project->isPublic()) {
            throw new \DomainException('Cannot comment on a private project.');
        }
        if (empty(trim($body))) {
            throw new \DomainException('Comment body cannot be empty.');
        }

        return ProjectComment::create([
            'project_id'   => $project->id,
            'user_id'      => $user?->id,
            'visitor_name' => $user ? $user->name : ($visitorName ?: 'Anonymous'),
            'body'         => $body,
            'status'       => CommentStatus::Pending,
        ]);
    }

    public function approveComment(ProjectComment $comment): ProjectComment
    {
        $comment->update(['status' => CommentStatus::Approved, 'moderated_at' => now()]);
        return $comment->fresh();
    }

    public function rejectComment(ProjectComment $comment): ProjectComment
    {
        $comment->update(['status' => CommentStatus::Rejected, 'moderated_at' => now()]);
        return $comment->fresh();
    }

    public function follow(Project $project, User $user): void
    {
        if (! $project->isPublic()) {
            throw new \DomainException('Cannot follow a private project.');
        }
        ProjectFollow::firstOrCreate(['user_id' => $user->id, 'project_id' => $project->id]);
    }

    public function unfollow(Project $project, User $user): void
    {
        ProjectFollow::where(['user_id' => $user->id, 'project_id' => $project->id])->delete();
    }

    public function featured(): \Illuminate\Database\Eloquent\Collection
    {
        return Project::where('visibility', ProjectVisibility::Featured)
            ->with(['showcase', 'pblBlock.studyProgram', 'teams'])
            ->whereHas('showcase', fn($q) => $q->whereNotNull('published_at'))
            ->orderBy(
                ProjectShowcase::select('feature_order')
                    ->whereColumn('project_id', 'projects.id')
                    ->limit(1)
            )
            ->limit(6)
            ->get();
    }

    public function trending(int $limit = 12): \Illuminate\Database\Eloquent\Collection
    {
        return Project::whereIn('visibility', [ProjectVisibility::Public, ProjectVisibility::Featured])
            ->with(['showcase', 'pblBlock.studyProgram', 'teams'])
            ->whereHas('showcase', fn($q) => $q->whereNotNull('published_at'))
            ->orderBy(
                ProjectShowcase::select('clap_count')
                    ->whereColumn('project_id', 'projects.id')
                    ->limit(1),
                'desc'
            )
            ->limit($limit)
            ->get();
    }

    public function browse(array $filters = []): \Illuminate\Pagination\LengthAwarePaginator
    {
        $query = Project::whereIn('visibility', [ProjectVisibility::Public, ProjectVisibility::Featured])
            ->with(['showcase', 'pblBlock.studyProgram', 'teams'])
            ->whereHas('showcase', fn($q) => $q->whereNotNull('published_at'));

        if (! empty($filters['search'])) {
            Like::contains($query, 'title', (string) $filters['search']);
        }

        if (! empty($filters['program_id'])) {
            $query->whereHas('pblBlock', fn($q) => $q->where('study_program_id', $filters['program_id']));
        }

        $sort = $filters['sort'] ?? 'claps';
        match ($sort) {
            'views'  => $query->orderBy(ProjectShowcase::select('view_count')->whereColumn('project_id', 'projects.id')->limit(1), 'desc'),
            'newest' => $query->orderBy(ProjectShowcase::select('published_at')->whereColumn('project_id', 'projects.id')->limit(1), 'desc'),
            default  => $query->orderBy(ProjectShowcase::select('clap_count')->whereColumn('project_id', 'projects.id')->limit(1), 'desc'),
        };

        return $query->paginate(12)->withQueryString();
    }

    public function stats(): array
    {
        return [
            'total_projects' => Project::whereIn('visibility', [ProjectVisibility::Public, ProjectVisibility::Featured])->count(),
            'total_claps'    => (int) ProjectShowcase::sum('clap_count'),
            'total_views'    => (int) ProjectShowcase::sum('view_count'),
        ];
    }
}
