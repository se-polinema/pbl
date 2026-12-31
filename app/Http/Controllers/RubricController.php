<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\PblBlock;
use App\Models\Rubric;
use App\Support\Access\Abilities;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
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

    public function store(Request $request, PblBlock $block)
    {
        Gate::authorize('create', [Rubric::class, $block, $request->integer('course_id') ?: null]);

        $data = $request->validate([
            'course_id'  => ['required', 'integer', Rule::exists('block_courses', 'course_id')->where('pbl_block_id', $block->id),
                // One rubric per course and block.
                Rule::unique('rubrics', 'course_id')->where('pbl_block_id', $block->id)],
            'name'       => ['required', 'string', 'max:255'],
            'definition' => ['required', 'array'],
        ]);

        $block->rubrics()->create([
            'course_id'  => $data['course_id'],
            'name'       => $data['name'],
            'definition' => $data['definition'],
            'is_active'  => true,
        ]);

        return redirect()->route('rubrics.index', $block)
            ->with('success', 'Rubric created successfully.');
    }

    public function show(Rubric $rubric)
    {
        Gate::authorize('view', $rubric);

        $block = $rubric->block;

        // Teams are listed for grading, so only the course lecturer gets them.
        $teams = $block->teams()->with('project')->get()
            ->filter(fn ($team) => Gate::allows('create', [Assessment::class, $team, $rubric]))
            ->values();

        $can = ['update' => Gate::allows('update', $rubric), 'grade' => $teams->isNotEmpty()];

        return Inertia::render('Rubrics/Show', [
            'rubric' => $rubric->load('course')->unsetRelation('block'),
            'teams'  => $teams,
            'can'    => $can,
        ]);
    }

    public function update(Request $request, Rubric $rubric)
    {
        Gate::authorize('update', $rubric);

        $data = $request->validate([
            'name'       => ['sometimes', 'string', 'max:255'],
            'definition' => ['sometimes', 'array'],
            'is_active'  => ['sometimes', 'boolean'],
        ]);

        $rubric->update($data);

        return back()->with('success', 'Rubric updated.');
    }
}
