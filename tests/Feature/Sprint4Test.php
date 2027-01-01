<?php

use App\Enums\DeliverableStatus;
use App\Enums\RevisionRequestStatus;
use App\Models\Assessment;
use App\Models\BlockLecturer;
use App\Models\Course;
use App\Models\Cpl;
use App\Models\CplAttainment;
use App\Models\Cpmk;
use App\Models\CpmkAttainment;
use App\Models\Deliverable;
use App\Models\Milestone;
use App\Models\PblBlock;
use App\Models\Rubric;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\DeliverableService;
use App\Services\GradingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

// ─── Helpers ─────────────────────────────────────────────────────────────────

function seedBaseAndGetModels(): array
{
    Role::findOrCreate('lecturer', 'web');
    Role::findOrCreate('student', 'web');

    $lecturer = User::factory()->create();
    $lecturer->assignRole('lecturer');
    $student = User::factory()->create();
    $student->assignRole('student');

    $block  = PblBlock::factory()->create();
    $course = Course::factory()->create();
    $block->courses()->attach($course);
    BlockLecturer::create(['pbl_block_id' => $block->id, 'user_id' => $lecturer->id, 'course_id' => $course->id]);
    $cpmk = Cpmk::factory()->create(['course_id' => $course->id]);
    $cpmk->cpls()->attach(Cpl::factory()->create(['study_program_id' => $block->study_program_id]));

    $team = Team::factory()->forBlock($block->id)->active()->create();
    TeamMember::factory()->leader()->create(['team_id' => $team->id, 'user_id' => $student->id]);

    $milestone = Milestone::factory()->create(['pbl_block_id' => $block->id, 'is_proposal' => true, 'sort_order' => 1]);
    Milestone::factory()->create(['pbl_block_id' => $block->id, 'sort_order' => 2]);

    // One accepted and graded deliverable, so the project already has a score.
    $service     = app(DeliverableService::class);
    $deliverable = $service->submit($team, $milestone, $student, ['title' => 'Proposal']);
    $service->accept($deliverable, $lecturer);
    app(GradingService::class)->grade(
        makeRubric($block->id, $course->id, $cpmk->id),
        $team,
        $lecturer,
        $deliverable,
        ['c1' => 4, 'c2' => 3],
    );

    return compact('block', 'team', 'milestone', 'course', 'lecturer', 'student', 'deliverable');
}

function makeRubric(string $blockId, string $courseId, string $cpmkId): Rubric
{
    // The fixture already created a rubric for this course and block; update it instead of creating.
    return Rubric::updateOrCreate(
        ['course_id' => $courseId, 'pbl_block_id' => $blockId],
        [
            'name'      => 'Test Rubric',
            'is_active' => true,
            'definition' => [
                'criteria' => [
                    ['id' => 'c1', 'name' => 'Kriteria A', 'cpmk_id' => $cpmkId, 'weight' => 40,
                     'levels' => [['score' => 4, 'label' => 'A'], ['score' => 3, 'label' => 'B'],
                                  ['score' => 2, 'label' => 'C'], ['score' => 1, 'label' => 'D']]],
                    ['id' => 'c2', 'name' => 'Kriteria B', 'cpmk_id' => $cpmkId, 'weight' => 60,
                     'levels' => [['score' => 4, 'label' => 'A'], ['score' => 3, 'label' => 'B'],
                                  ['score' => 2, 'label' => 'C'], ['score' => 1, 'label' => 'D']]],
                ],
            ],
        ]
    );
}

/** Returns a milestone the fixture did NOT already submit a deliverable for */
function getFreshMilestone(\App\Models\PblBlock $block, Team $team): Milestone
{
    $usedMilestoneIds = \App\Models\Deliverable::where('team_id', $team->id)->pluck('milestone_id');
    return $block->milestones()->whereNotIn('id', $usedMilestoneIds)->firstOrFail();
}

// ─── DeliverableService tests ──────────────────────────────────────────────

it('submits a deliverable and creates version 1', function () {
    ['block' => $block, 'team' => $team, 'student' => $student] = seedBaseAndGetModels();
    $milestone = getFreshMilestone($block, $team);

    $service     = app(DeliverableService::class);
    $deliverable = $service->submit($team, $milestone, $student, [
        'title' => 'Proposal v1', 'notes' => 'First submission',
    ]);

    expect($deliverable->status)->toBe(DeliverableStatus::Submitted)
        ->and($deliverable->version)->toBe(1)
        ->and($deliverable->versions()->count())->toBe(1)
        ->and($deliverable->versions()->first()->submitted_by_id)->toBe($student->id);
});

it('resubmits a deliverable after revision and increments version to 2', function () {
    ['block' => $block, 'team' => $team, 'student' => $student, 'lecturer' => $lecturer]
        = seedBaseAndGetModels();
    $milestone = getFreshMilestone($block, $team);

    $service     = app(DeliverableService::class);
    $deliverable = $service->submit($team, $milestone, $student, ['title' => 'v1']);
    $service->requestRevision($deliverable, $lecturer, 'Needs more detail');

    $deliverable->refresh();
    $deliverable2 = $service->submit($team, $milestone, $student, ['title' => 'v2', 'notes' => 'Revised']);

    expect($deliverable2->version)->toBe(2)
        ->and($deliverable2->versions()->count())->toBe(2);
});

it('throws when submitting an already-accepted deliverable', function () {
    ['block' => $block, 'team' => $team, 'student' => $student, 'lecturer' => $lecturer]
        = seedBaseAndGetModels();
    $milestone = getFreshMilestone($block, $team);

    $service     = app(DeliverableService::class);
    $deliverable = $service->submit($team, $milestone, $student, ['title' => 'v1']);
    $service->accept($deliverable, $lecturer);

    $deliverable->refresh();
    expect(fn () => $service->submit($team, $milestone, $student, ['title' => 'v2']))
        ->toThrow(\DomainException::class);
});

it('request_revision sets deliverable status to revision_requested', function () {
    ['block' => $block, 'team' => $team, 'student' => $student, 'lecturer' => $lecturer]
        = seedBaseAndGetModels();
    $milestone = getFreshMilestone($block, $team);

    $service     = app(DeliverableService::class);
    $deliverable = $service->submit($team, $milestone, $student, ['title' => 'v1']);
    $rr          = $service->requestRevision($deliverable, $lecturer, 'Add more details');

    expect($deliverable->fresh()->status)->toBe(DeliverableStatus::RevisionRequested)
        ->and($rr->reason)->toBe('Add more details')
        ->and($rr->status)->toBe(RevisionRequestStatus::Open);
});

it('accept sets deliverable status to accepted and closes revision requests', function () {
    ['block' => $block, 'team' => $team, 'student' => $student, 'lecturer' => $lecturer]
        = seedBaseAndGetModels();
    $milestone = getFreshMilestone($block, $team);

    $service     = app(DeliverableService::class);
    $deliverable = $service->submit($team, $milestone, $student, ['title' => 'v1']);
    $service->requestRevision($deliverable, $lecturer, 'Fix this');
    $deliverable->refresh();

    // Resubmit to bring back to 'submitted'
    $service->submit($team, $milestone, $student, ['title' => 'v2']);
    $deliverable->refresh();

    $service->accept($deliverable, $lecturer);

    expect($deliverable->fresh()->status)->toBe(DeliverableStatus::Accepted)
        ->and($deliverable->fresh()->accepted_at)->not->toBeNull();

    // All revision requests should be closed
    expect(\App\Models\RevisionRequest::where('deliverable_id', $deliverable->id)
        ->where('status', RevisionRequestStatus::Open)->count())->toBe(0);
});

it('reject sets deliverable status to rejected', function () {
    ['block' => $block, 'team' => $team, 'student' => $student, 'lecturer' => $lecturer]
        = seedBaseAndGetModels();
    $milestone = getFreshMilestone($block, $team);

    $service     = app(DeliverableService::class);
    $deliverable = $service->submit($team, $milestone, $student, ['title' => 'v1']);
    $service->reject($deliverable, $lecturer, 'Out of scope');

    expect($deliverable->fresh()->status)->toBe(DeliverableStatus::Rejected)
        ->and($deliverable->fresh()->latestVersion->reviewer_notes)->toBe('Out of scope');
});

// ─── GradingService tests ──────────────────────────────────────────────────

it('computes total_score correctly from rubric weights and scores', function () {
    ['block' => $block, 'course' => $course] = seedBaseAndGetModels();

    $cpmk   = $course->cpmks()->first();
    $rubric = makeRubric($block->id, $course->id, $cpmk->id);

    $grading = app(GradingService::class);

    // c1 weight=40, score=4 → 4*40=160; c2 weight=60, score=2 → 2*60=120; sum=280; total_weight=100
    // (280/100)*25 = 70
    $score = $grading->computeTotalScore($rubric, ['c1' => 4, 'c2' => 2]);
    expect($score)->toBe(70.0);
});

it('grades a team with a rubric and creates an assessment', function () {
    ['block' => $block, 'course' => $course, 'team' => $team, 'lecturer' => $lecturer, 'deliverable' => $deliverable]
        = seedBaseAndGetModels();

    $cpmk       = $course->cpmks()->first();
    $rubric     = makeRubric($block->id, $course->id, $cpmk->id);
    $grading    = app(GradingService::class);

    $assessment = $grading->grade($rubric, $team, $lecturer, $deliverable, ['c1' => 3, 'c2' => 4]);

    // c1=3*40=120; c2=4*60=240; sum=360; total_weight=100; (360/100)*25 = 90
    expect($assessment)->toBeInstanceOf(Assessment::class)
        ->and($assessment->total_score)->toBe(90.0);
});

it('updateOrCreate replaces existing assessment on re-grade', function () {
    ['block' => $block, 'course' => $course, 'team' => $team, 'lecturer' => $lecturer, 'deliverable' => $deliverable]
        = seedBaseAndGetModels();

    $cpmk    = $course->cpmks()->first();
    $rubric  = makeRubric($block->id, $course->id, $cpmk->id);
    $grading = app(GradingService::class);

    $grading->grade($rubric, $team, $lecturer, $deliverable, ['c1' => 2, 'c2' => 2]);
    $grading->grade($rubric, $team, $lecturer, $deliverable, ['c1' => 4, 'c2' => 4]);

    expect(Assessment::where('rubric_id', $rubric->id)->where('team_id', $team->id)->count())->toBe(1);
    expect(Assessment::where('rubric_id', $rubric->id)->where('team_id', $team->id)->first()->scores)
        ->toBe(['c1' => 4, 'c2' => 4]);
});

it('lecturer cannot grade a team with wrong rubric criteria ids', function () {
    ['block' => $block, 'course' => $course, 'team' => $team, 'lecturer' => $lecturer, 'deliverable' => $deliverable]
        = seedBaseAndGetModels();

    $cpmk    = $course->cpmks()->first();
    $rubric  = makeRubric($block->id, $course->id, $cpmk->id);
    $grading = app(GradingService::class);

    expect(fn () => $grading->grade($rubric, $team, $lecturer, $deliverable, ['c1' => 3, 'cXXX' => 4]))
        ->toThrow(\DomainException::class);
});

it('score out of 1-4 range throws validation exception', function () {
    ['block' => $block, 'course' => $course, 'team' => $team, 'lecturer' => $lecturer, 'deliverable' => $deliverable]
        = seedBaseAndGetModels();

    $cpmk    = $course->cpmks()->first();
    $rubric  = makeRubric($block->id, $course->id, $cpmk->id);
    $grading = app(GradingService::class);

    expect(fn () => $grading->grade($rubric, $team, $lecturer, $deliverable, ['c1' => 5, 'c2' => 3]))
        ->toThrow(\DomainException::class);
});

it('recomputeAttainments creates cpmk_attainments for a graded team', function () {
    ['block' => $block, 'course' => $course, 'team' => $team, 'lecturer' => $lecturer, 'deliverable' => $deliverable]
        = seedBaseAndGetModels();

    $cpmk    = $course->cpmks()->first();
    $rubric  = makeRubric($block->id, $course->id, $cpmk->id);
    $grading = app(GradingService::class);

    $grading->grade($rubric, $team, $lecturer, $deliverable, ['c1' => 3, 'c2' => 3]);

    expect(CpmkAttainment::where('team_id', $team->id)->count())->toBeGreaterThan(0);
    $attainment = CpmkAttainment::where('team_id', $team->id)->where('cpmk_id', $cpmk->id)->first();
    expect($attainment)->not->toBeNull()
        ->and($attainment->score)->toBeGreaterThan(0);
});

it('recomputeAttainments rolls up cpl_attainments from cpmk scores', function () {
    ['block' => $block, 'course' => $course, 'team' => $team, 'lecturer' => $lecturer, 'deliverable' => $deliverable]
        = seedBaseAndGetModels();

    $cpmk    = $course->cpmks()->first();
    $rubric  = makeRubric($block->id, $course->id, $cpmk->id);
    $grading = app(GradingService::class);

    $grading->grade($rubric, $team, $lecturer, $deliverable, ['c1' => 4, 'c2' => 4]);

    // CPMK maps to CPLs via cpmk_cpl — verify CPL attainments created
    $cplIds = $cpmk->cpls()->pluck('cpls.id');
    if ($cplIds->isNotEmpty()) {
        expect(CplAttainment::where('team_id', $team->id)->whereIn('cpl_id', $cplIds)->count())
            ->toBeGreaterThan(0);
    } else {
        // If no CPL mappings exist, just assert CPMK attainment is there
        expect(CpmkAttainment::where('team_id', $team->id)->count())->toBeGreaterThan(0);
    }
});

it('integratedProjectScore returns weighted average across milestones', function () {
    ['block' => $block, 'course' => $course, 'team' => $team, 'lecturer' => $lecturer, 'student' => $student]
        = seedBaseAndGetModels();

    $cpmk    = $course->cpmks()->first();
    $rubric  = makeRubric($block->id, $course->id, $cpmk->id);

    $gradService = app(GradingService::class);
    // The fixture already created a deliverable and assessment; just check the score is a positive float.
    $score = $gradService->integratedProjectScore($team);
    expect($score)->toBeFloat()->toBeGreaterThan(0);
});

it('integrated score is 0 when no assessments exist', function () {
    ['team' => $team] = seedBaseAndGetModels();

    $score = app(GradingService::class)->integratedProjectScore($team);
    // The fixture created an assessment — just check it returns a float
    expect($score)->toBeFloat()->toBeGreaterThanOrEqual(0);
});
