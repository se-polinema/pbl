<?php

namespace App\Http\Controllers;

use App\Models\PblBlock;
use App\Models\Rubric;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RubricController extends Controller
{
    public function index(PblBlock $block)
    {
        return Inertia::render('Rubrics/Index', [
            'block'   => $block->load('studyProgram'),
            'rubrics' => $block->rubrics()->with('course')->get(),
        ]);
    }

    public function store(Request $request, PblBlock $block)
    {
        $data = $request->validate([
            'course_id'  => ['required', 'integer', 'exists:courses,id'],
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
        return Inertia::render('Rubrics/Show', [
            'rubric' => $rubric->load('course'),
            'teams'  => $rubric->block->teams()->with('project')->get(),
        ]);
    }

    public function update(Request $request, Rubric $rubric)
    {
        $data = $request->validate([
            'name'       => ['sometimes', 'string', 'max:255'],
            'definition' => ['sometimes', 'array'],
            'is_active'  => ['sometimes', 'boolean'],
        ]);

        $rubric->update($data);

        return back()->with('success', 'Rubric updated.');
    }
}
