<?php

namespace App\Http\Controllers;

use App\Enums\StudentStatus;
use App\Http\Requests\ClassStudentRequest;
use App\Http\Requests\StudentStatusRequest;
use App\Models\ClassGroup;
use App\Models\ClassMember;
use App\Models\User;
use App\Services\ClassRosterService;
use App\Services\StudentLeaveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** The students of one class (PRD-17). */
class ClassRosterController extends Controller
{
    public function __construct(private readonly ClassRosterService $roster) {}

    public function show(ClassGroup $classGroup): Response
    {
        Gate::authorize('view', $classGroup);

        $manages = Gate::allows('manageRoster', $classGroup);

        return Inertia::render('Classes/Show', [
            'classGroup' => $classGroup->load('studyProgram:id,name', 'academicTerm')->only(['id', 'name', 'level'])
                + ['program' => $classGroup->studyProgram->name, 'term' => $classGroup->academicTerm->label],
            'students' => $this->roster->students($classGroup),
            'candidates' => $manages ? $this->roster->candidates($classGroup) : [],
            'classes' => $manages ? ClassGroup::where('study_program_id', $classGroup->study_program_id)
                ->where('academic_term_id', $classGroup->academic_term_id)
                ->whereKeyNot($classGroup->id)
                ->orderBy('name')
                ->get(['id', 'name']) : [],
            'statuses' => array_map(fn (StudentStatus $s) => ['value' => $s->value, 'label' => $s->label()], StudentStatus::cases()),
            'can' => ['manage' => $manages],
        ]);
    }

    public function store(ClassStudentRequest $request, ClassGroup $classGroup): RedirectResponse
    {
        try {
            $this->roster->place(User::findOrFail($request->validated('user_id')), $classGroup);
        } catch (\DomainException $e) {
            return back()->withErrors(['user_id' => $e->getMessage()]);
        }

        return back()->with('success', 'Class list saved.');
    }

    public function destroy(ClassGroup $classGroup, User $user): RedirectResponse
    {
        Gate::authorize('manageRoster', $classGroup);

        try {
            $this->roster->remove($classGroup, $user);
        } catch (\DomainException $e) {
            return back()->withErrors(['user_id' => $e->getMessage()]);
        }

        return back()->with('success', 'Student removed from the class.');
    }

    public function status(StudentStatusRequest $request, ClassGroup $classGroup, User $user, StudentLeaveService $leave): RedirectResponse
    {
        abort_unless(ClassMember::where('class_group_id', $classGroup->id)->where('user_id', $user->id)->exists(), 404);

        try {
            $leave->setStatus(
                $user,
                $classGroup->study_program_id,
                $classGroup->academic_term_id,
                StudentStatus::from($request->validated('status')),
                $request->user(),
                $request->validated('note'),
                $request->validated('leaders') ?? [],
            );
        } catch (\DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', 'Status saved.');
    }
}
