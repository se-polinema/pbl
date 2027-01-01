<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClassGroupRequest;
use App\Models\ClassGroup;
use App\Models\StudyProgram;
use App\Services\TermContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ClassGroupController extends Controller
{
    public function index(TermContext $terms): Response
    {
        Gate::authorize('viewAny', ClassGroup::class);

        $user   = auth()->user();
        $termId = $terms->currentId();

        return Inertia::render('Classes/Index', [
            'classGroups' => ClassGroup::with('studyProgram:id,code,name')
                ->withCount(['members', 'enrollments', 'teams'])
                ->when($termId, fn ($q) => $q->where('academic_term_id', $termId))
                ->when(! $user->isAdmin(), fn ($q) => $q->where('study_program_id', $user->study_program_id))
                ->orderBy('name')
                ->get(),
            'can' => ['fillTerm' => Gate::allows('fillTerm', [ClassGroup::class, $terms->current()])],
            'studyPrograms' => StudyProgram::when(! $user->isAdmin(), fn ($q) => $q->whereKey($user->study_program_id))
                ->orderBy('code')
                ->get(['id', 'code', 'name']),
        ]);
    }

    public function store(ClassGroupRequest $request): RedirectResponse
    {
        ClassGroup::create($request->validated());

        return back()->with('success', 'Class created.');
    }

    public function update(ClassGroupRequest $request, ClassGroup $classGroup): RedirectResponse
    {
        $classGroup->update($request->validated());

        return back()->with('success', 'Class saved.');
    }

    public function destroy(ClassGroup $classGroup): RedirectResponse
    {
        Gate::authorize('delete', $classGroup);

        if ($classGroup->isInUse()) {
            return back()->withErrors(['class' => 'This class has students, teams or lecturers and cannot be deleted.']);
        }

        $classGroup->delete();

        return back()->with('success', 'Class deleted.');
    }
}
