<?php

namespace App\Http\Controllers;

use App\Http\Requests\EnrollStudentsRequest;
use App\Http\Requests\StoreBlockRequest;
use App\Models\AcademicTerm;
use App\Models\Course;
use App\Models\PblBlock;
use App\Models\ScheduleTemplate;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\PblBlockService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BlockController extends Controller
{
    public function __construct(private PblBlockService $blockService) {}

    public function index(): Response
    {
        $termId = app(\App\Services\TermContext::class)->currentId();

        $blocks = PblBlock::with(['studyProgram', 'academicTerm', 'coordinator'])
            ->when($termId, fn ($q) => $q->forTerm($termId))
            ->latest()
            ->paginate(15);

        return Inertia::render('Blocks/Index', [
            'blocks' => $blocks,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Blocks/Create', [
            'studyPrograms'     => StudyProgram::with('department')->get(['id', 'name', 'code', 'department_id']),
            'academicTerms'     => AcademicTerm::where('is_active', true)->get(['id', 'name', 'code']),
            'scheduleTemplates' => ScheduleTemplate::with('milestones')->get(),
            'lecturers'         => User::role('lecturer')->get(['id', 'name', 'nip']),
            'courses'           => Course::where('is_pbl', true)->with('studyProgram')->get(['id', 'code', 'name', 'study_program_id']),
        ]);
    }

    public function store(StoreBlockRequest $request): \Illuminate\Http\RedirectResponse
    {
        $block = $this->blockService->createWithTimeline($request->validated());

        return redirect()->route('blocks.show', $block)
            ->with('success', 'PBL block created with timeline.');
    }

    public function show(PblBlock $block): Response
    {
        $block->load([
            'studyProgram',
            'academicTerm',
            'scheduleTemplate',
            'coordinator',
            'blockCourses.course',
            'blockLecturers.user',
            'blockLecturers.course',
            'milestones',
            'enrollments.user',
            'projects.latestProposal',
        ]);

        return Inertia::render('Blocks/Show', [
            'block' => $block,
        ]);
    }

    public function enroll(EnrollStudentsRequest $request, PblBlock $block): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validated();
        $this->blockService->enrollStudents(
            $block,
            $validated['student_ids'],
            $validated['class_name'] ?? null
        );

        return back()->with('success', count($validated['student_ids']) . ' student(s) enrolled.');
    }
}
