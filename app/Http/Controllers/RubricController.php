<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateRubricRequest;
use App\Http\Requests\StoreRubricRequest;
use App\Models\Assessment;
use App\Models\PblBlock;
use App\Models\Rubric;
use App\Support\Access\Abilities;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class RubricController extends Controller
{
    public function index(PblBlock $block)
    {
        Gate::authorize('viewAny', [Rubric::class, $block]);

        $rubrics = $block->rubrics()->with('course')->get()
            ->filter(fn (Rubric $rubric) => Gate::allows('view', $rubric))
            ->values();

        // The courses the user may write a rubric for.
        $courses = $block->blockCourses()->with('course')->get()
            ->filter(fn ($blockCourse) => Gate::allows('create', [Rubric::class, $block, $blockCourse->course_id]))
            ->values();

        return Inertia::render('Rubrics/Index', [
            'block'   => $block->load('studyProgram')->setRelation('blockCourses', $courses),
            'rubrics' => $rubrics,
            'can'     => ['create' => $courses->isNotEmpty()],
        ]);
    }

    public function store(StoreRubricRequest $request, PblBlock $block)
    {
        $block->rubrics()->create($request->validated() + ['is_active' => true]);

        return redirect()->route('rubrics.index', $block)
            ->with('success', 'Rubric created successfully.');
    }

    public function show(Rubric $rubric)
    {
        Gate::authorize('view', $rubric);

        $block = $rubric->block;

        // Teams are listed for grading, so only the course lecturer gets them.
        $teams = $block->teams()->with('project', 'deliverables.milestone')->get()
            ->filter(fn ($team) => Gate::allows('create', [Assessment::class, $team, $rubric]))
            ->values();

        // A grade belongs to a deliverable, offered in milestone order.
        $teams->each(fn ($team) => $team->setRelation(
            'deliverables',
            $team->deliverables->sortBy('milestone.sort_order')->values(),
        ));

        $can = ['update' => Gate::allows('update', $rubric), 'grade' => $teams->isNotEmpty()];

        return Inertia::render('Rubrics/Show', [
            'rubric' => $rubric->load('course')->unsetRelation('block'),
            'teams'  => $teams,
            'can'    => $can,
        ]);
    }

    public function update(UpdateRubricRequest $request, Rubric $rubric)
    {
        $rubric->update($request->validated());

        return back()->with('success', 'Rubric updated.');
    }
}
