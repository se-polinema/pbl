<?php

namespace App\Http\Controllers\Showcase;

use App\Http\Resources\User\PublicUserResource;
use App\Enums\CommentStatus;
use App\Enums\ProjectVisibility;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\StudyProgram;
use App\Services\ShowcaseService;
use App\Support\Uuid;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ShowcaseController extends Controller
{
    public function __construct(private ShowcaseService $service) {}

    public function home()
    {
        return Inertia::render('Public/Showcase/Home', [
            'featured' => $this->service->featured(),
            'trending' => $this->service->trending(6),
            'stats'    => $this->service->stats(),
        ]);
    }

    public function browse(Request $request)
    {
        Uuid::orFail($request->query('program_id'));

        return Inertia::render('Public/Showcase/Browse', [
            'projects' => $this->service->browse($request->only(['search', 'program_id', 'sort'])),
            'programs' => StudyProgram::select('id', 'name', 'code')->get(),
            'filters'  => $request->only(['search', 'program_id', 'sort']),
        ]);
    }

    public function show(string $slug)
    {
        $project = Project::where('slug', $slug)
            ->whereIn('visibility', [ProjectVisibility::Public, ProjectVisibility::Featured])
            ->with([
                'showcase',
                'pblBlock.studyProgram',
                'pblBlock.academicTerm',
                'teams.users',
                'projectCourses.course',
            ])
            ->firstOrFail();

        $this->service->recordView($project);

        // SEC-17: anonymous visitors get the public fields of team members only.
        foreach ($project->teams as $team) {
            $team->setRelation('users', $team->users->toBase()
                ->map(fn ($user) => collect((new PublicUserResource($user))->resolve())));
        }

        return Inertia::render('Public/Showcase/ProjectPage', [
            'project'  => $project,
            'comments' => $project->comments()->where('status', CommentStatus::Approved)->latest()->get(),
            'myClaps'  => 0,
        ]);
    }
}
