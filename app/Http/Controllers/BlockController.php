<?php

namespace App\Http\Controllers;

use App\Http\Resources\User\MemberUserResource;
use App\Http\Resources\User\UserPresenter;
use App\Http\Requests\AssignLecturerClassesRequest;
use App\Http\Requests\EnrollClassRequest;
use App\Http\Requests\EnrollStudentsRequest;
use App\Models\BlockLecturer;
use App\Http\Requests\StoreBlockRequest;
use App\Models\AcademicTerm;
use App\Http\Requests\MoveEnrollmentClassRequest;
use App\Models\ClassGroup;
use App\Models\Enrollment;
use App\Models\Course;
use App\Models\PblBlock;
use App\Models\Project;
use App\Models\ScheduleTemplate;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\PblBlockService;
use App\Support\Access\Abilities;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BlockController extends Controller
{
    public function __construct(private PblBlockService $blockService) {}

    public function index(): Response
    {
        Gate::authorize('viewAny', PblBlock::class);

        $termId = app(\App\Services\TermContext::class)->currentId();

        $blocks = PblBlock::with(['studyProgram', 'academicTerm', 'coordinator'])
            ->when($termId, fn ($q) => $q->forTerm($termId))
            ->tap(fn ($q) => app(\App\Support\Access\Scope::class)->visibleBlocks($q, auth()->user()))
            ->latest()
            ->paginate(15);

        foreach ($blocks as $block) {
            UserPresenter::for(auth()->user(), $block)->on($block, 'coordinator');
        }

        return Inertia::render('Blocks/Index', [
            'blocks' => $blocks,
            'can'    => Abilities::of(['create' => ['create', PblBlock::class]]),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', PblBlock::class);

        return Inertia::render('Blocks/Create', [
            'studyPrograms'     => StudyProgram::with('department')
                ->when(! auth()->user()->isAdmin(), fn ($q) => $q->whereKey(auth()->user()->study_program_id))
                ->get(['id', 'name', 'code', 'department_id']),
            'academicTerms'     => AcademicTerm::where('is_active', true)->get(['id', 'name', 'code']),
            'scheduleTemplates' => ScheduleTemplate::with('milestones')->get(),
            'lecturers'         => MemberUserResource::collection(User::role('lecturer')->get())->resolve(),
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
        Gate::authorize('view', $block);

        $seesEnrollments = Gate::allows('viewEnrollments', $block);

        $block->load(array_merge([
            'studyProgram',
            'academicTerm',
            'scheduleTemplate',
            'coordinator',
            'blockCourses.course',
            'blockLecturers.user',
            'blockLecturers.course',
            'blockLecturers.classGroups:id,name',
            'milestones',
        ], $seesEnrollments ? ['enrollments.user', 'enrollments.classGroup'] : []));

        $block->setRelation('projects', Project::where('pbl_block_id', $block->id)
            ->tap(fn ($q) => app(\App\Support\Access\Scope::class)->visibleProjects($q, auth()->user()))
            ->with('latestProposal')
            ->get());

        $can = Abilities::of([
            'viewEnrollments' => ['viewEnrollments', $block],
            'enroll'          => ['enroll', $block],
            'assignClasses'   => ['assignClasses', $block],
            'import'          => ['import', $block],
            'clone'           => ['clone', $block],
            'logbookWeeks'    => ['viewLogbookWeeks', $block],
            'propose'         => ['propose', [Project::class, $block]],
        ]);

        UserPresenter::for(auth()->user(), $block)
            ->on($block, 'coordinator', 'blockLecturers.user', 'enrollments.user');

        return Inertia::render('Blocks/Show', [
            'block'       => $block,
            'classGroups' => $can['enroll'] ? ClassGroup::forBlock($block)->withCount('members')->orderBy('name')->get(['id', 'name']) : [],
            'can'         => $can,
            'candidates'  => $can['enroll'] ? $this->blockService->enrollCandidates($block) : [],
        ]);
    }

    public function assignClasses(AssignLecturerClassesRequest $request, PblBlock $block, BlockLecturer $blockLecturer): \Illuminate\Http\RedirectResponse
    {
        $blockLecturer->classGroups()->sync($request->validated('class_group_ids'));

        return back()->with('success', 'Classes saved.');
    }

    public function enroll(EnrollStudentsRequest $request, PblBlock $block): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validated();
        $left = $this->blockService->enrollStudents(
            $block,
            $validated['student_ids'],
            ClassGroup::findOrFail($validated['class_group_id'])
        );

        return $this->enrolled(count($validated['student_ids']) - count($left), $left);
    }

    public function enrollClass(EnrollClassRequest $request, PblBlock $block): \Illuminate\Http\RedirectResponse
    {
        $result = $this->blockService->enrollClass($block, ClassGroup::findOrFail($request->validated('class_group_id')));

        return $this->enrolled($result['enrolled'], $result['left']);
    }

    /** @param list<array{name: string, reason: string}> $left */
    private function enrolled(int $number, array $left): \Illuminate\Http\RedirectResponse
    {
        $response = back()->with('success', $number.' student(s) enrolled.');

        return $left === [] ? $response : $response->withErrors(['enroll' => 'Left out: '.implode(' ', array_map(
            fn (array $student) => "{$student['name']}: {$student['reason']}", $left))]);
    }

    public function moveClass(MoveEnrollmentClassRequest $request, PblBlock $block, Enrollment $enrollment): \Illuminate\Http\RedirectResponse
    {
        try {
            $this->blockService->moveToClass($enrollment, ClassGroup::findOrFail($request->validated('class_group_id')));
        } catch (\DomainException $e) {
            return back()->withErrors(['class_group_id' => $e->getMessage()]);
        }

        return back()->with('success', 'Class changed.');
    }
}
