<?php

use App\Enums\ProjectSharingMode;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Enums\ProposalStatus;
use App\Models\AcademicTerm;
use App\Models\BlockLecturer;
use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Milestone;
use App\Models\PblBlock;
use App\Models\Project;
use App\Models\ProjectProposal;
use App\Models\ScheduleTemplate;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\PblBlockService;
use App\Services\ProposalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

// ─── Helpers ──────────────────────────────────────────────────────────────────

function makeRoles(): void
{
    foreach (['student', 'lecturer', 'program_coordinator', 'kaprodi', 'kajur'] as $role) {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
    }
}

function seedBlock(): array
{
    makeRoles();

    $dept = Department::factory()->create(['code' => 'JTI', 'name' => 'JTI', 'short_name' => 'JTI']);
    $sp   = StudyProgram::factory()->create(['department_id' => $dept->id, 'code' => 'TI', 'name' => 'TI', 'short_name' => 'TI', 'level' => 'D4']);
    $term = AcademicTerm::factory()->create(['start_date' => '2025-09-01', 'end_date' => '2026-01-31', 'is_active' => true]);

    $template = ScheduleTemplate::factory()->create(['total_weeks' => 16, 'is_default' => true]);
    $template->milestones()->createMany([
        ['label' => 'Proposal',      'week_offset' => 4,  'sort_order' => 1, 'is_gate' => true, 'is_proposal' => true,  'is_defense' => false, 'weight' => 15.00],
        ['label' => 'Milestone 1',   'week_offset' => 8,  'sort_order' => 2, 'is_gate' => true, 'is_proposal' => false, 'is_defense' => false, 'weight' => 20.00],
        ['label' => 'Milestone 2',   'week_offset' => 12, 'sort_order' => 3, 'is_gate' => true, 'is_proposal' => false, 'is_defense' => false, 'weight' => 25.00],
        ['label' => 'Defense & Expo','week_offset' => 16, 'sort_order' => 4, 'is_gate' => true, 'is_proposal' => false, 'is_defense' => true,  'weight' => 40.00],
    ]);

    $course1 = Course::factory()->create(['study_program_id' => $sp->id, 'code' => 'TI601', 'is_pbl' => true]);
    $course2 = Course::factory()->create(['study_program_id' => $sp->id, 'code' => 'TI602', 'is_pbl' => true]);

    $lecturer = User::factory()->create();
    $lecturer->assignRole('lecturer');
    $kaprodi = User::factory()->create();
    $kaprodi->assignRole('kaprodi');
    $kaprodi->forceFill(['study_program_id' => $sp->id])->save();
    $student = User::factory()->create();
    $student->assignRole('student');

    return compact('sp', 'term', 'template', 'course1', 'course2', 'lecturer', 'kaprodi', 'student');
}

// ─── Milestone Date Formula ────────────────────────────────────────────────────

test('milestone due dates are calculated correctly from term start date', function () {
    $data = seedBlock();
    $service = app(PblBlockService::class);

    $block = $service->createWithTimeline([
        'study_program_id'     => $data['sp']->id,
        'academic_term_id'     => $data['term']->id,
        'schedule_template_id' => $data['template']->id,
        'name'                 => 'Test Block',
        'course_ids'           => [$data['course1']->id],
    ]);

    // start = 2025-09-01; offset 4 → +21 days = 2025-09-22
    $proposal = $block->milestones->firstWhere('is_proposal', true);
    expect($proposal->due_date->toDateString())->toBe('2025-09-22');

    // offset 16 → +105 days = 2025-12-15
    $defense = $block->milestones->firstWhere('is_defense', true);
    expect($defense->due_date->toDateString())->toBe('2025-12-15');
});

test('milestone weights sum to 100', function () {
    $data = seedBlock();
    $service = app(PblBlockService::class);

    $block = $service->createWithTimeline([
        'study_program_id'     => $data['sp']->id,
        'academic_term_id'     => $data['term']->id,
        'schedule_template_id' => $data['template']->id,
        'name'                 => 'Weight Test',
        'course_ids'           => [$data['course1']->id],
    ]);

    $sum = $block->milestones->sum('weight');
    expect($sum)->toBe(100.0);
});

test('gate milestones have approval_required set to true', function () {
    $data = seedBlock();
    $service = app(PblBlockService::class);

    $block = $service->createWithTimeline([
        'study_program_id'     => $data['sp']->id,
        'academic_term_id'     => $data['term']->id,
        'schedule_template_id' => $data['template']->id,
        'name'                 => 'Gate Test',
        'course_ids'           => [$data['course1']->id],
    ]);

    $block->milestones->each(fn ($m) => expect($m->approval_required)->toBe($m->is_gate));
});

// ─── Enrollment ───────────────────────────────────────────────────────────────

test('enroll students creates enrollment records', function () {
    $data = seedBlock();
    $service = app(PblBlockService::class);

    $block = $service->createWithTimeline([
        'study_program_id'     => $data['sp']->id,
        'academic_term_id'     => $data['term']->id,
        'schedule_template_id' => $data['template']->id,
        'name'                 => 'Enroll Test',
        'course_ids'           => [$data['course1']->id],
    ]);

    $service->enrollStudents($block, [$data['student']->id], $service->classNamed($block, '3B-TI'));

    expect(Enrollment::where('pbl_block_id', $block->id)->where('user_id', $data['student']->id)->exists())->toBeTrue();
    expect(Enrollment::where('pbl_block_id', $block->id)->first()->classGroup->name)->toBe('3B-TI');
});

test('enrolling same student twice does not create duplicate', function () {
    $data = seedBlock();
    $service = app(PblBlockService::class);

    $block = $service->createWithTimeline([
        'study_program_id'     => $data['sp']->id,
        'academic_term_id'     => $data['term']->id,
        'schedule_template_id' => $data['template']->id,
        'name'                 => 'Dedup Enroll Test',
        'course_ids'           => [$data['course1']->id],
    ]);

    $service->enrollStudents($block, [$data['student']->id], $service->classNamed($block, '3B-TI'));
    $service->enrollStudents($block, [$data['student']->id], $service->classNamed($block, '3B-TI'));

    expect(Enrollment::where('pbl_block_id', $block->id)->count())->toBe(1);
});

// ─── Proposal Service ─────────────────────────────────────────────────────────

test('proposing a project creates project and proposal with correct statuses', function () {
    $data = seedBlock();
    $blockService = app(PblBlockService::class);
    $proposalService = app(ProposalService::class);

    $block = $blockService->createWithTimeline([
        'study_program_id'     => $data['sp']->id,
        'academic_term_id'     => $data['term']->id,
        'schedule_template_id' => $data['template']->id,
        'name'                 => 'Proposal Test',
        'course_ids'           => [$data['course1']->id, $data['course2']->id],
    ]);

    $proposal = $proposalService->propose($block, $data['lecturer'], [
        'title'       => 'Demo Project',
        'description' => 'Test description',
        'type'        => ProjectType::Internal,
        'sharing_mode' => ProjectSharingMode::Exclusive,
        'max_team_size' => 5,
    ]);

    expect($proposal->status)->toBe(ProposalStatus::Submitted);
    expect($proposal->project->status)->toBe(ProjectStatus::Proposed);
    expect($proposal->project->proposed_by_role)->toBe('lecturer');

    // Mirror block courses onto project
    expect($proposal->project->projectCourses()->count())->toBe(2);
});

test('student proposer gets role student in proposal', function () {
    $data = seedBlock();
    $blockService = app(PblBlockService::class);
    $proposalService = app(ProposalService::class);

    $block = $blockService->createWithTimeline([
        'study_program_id'     => $data['sp']->id,
        'academic_term_id'     => $data['term']->id,
        'schedule_template_id' => $data['template']->id,
        'name'                 => 'Student Proposal Test',
        'course_ids'           => [$data['course1']->id],
    ]);

    $proposal = $proposalService->propose($block, $data['student'], [
        'title'       => 'Student Project',
        'type'        => ProjectType::Internal,
        'sharing_mode' => ProjectSharingMode::Exclusive,
        'max_team_size' => 4,
    ]);

    expect($proposal->proposer_role)->toBe('student');
    expect($proposal->project->proposed_by_role)->toBe('student');
});

test('approving a proposal sets correct statuses', function () {
    $data = seedBlock();
    $blockService = app(PblBlockService::class);
    $proposalService = app(ProposalService::class);

    $block = $blockService->createWithTimeline([
        'study_program_id'     => $data['sp']->id,
        'academic_term_id'     => $data['term']->id,
        'schedule_template_id' => $data['template']->id,
        'name'                 => 'Approve Test',
        'course_ids'           => [$data['course1']->id],
    ]);

    $proposal = $proposalService->propose($block, $data['lecturer'], [
        'title'       => 'Approved Project',
        'type'        => ProjectType::Internal,
        'sharing_mode' => ProjectSharingMode::Exclusive,
        'max_team_size' => 5,
    ]);

    $proposalService->approve($proposal, $data['kaprodi'], 'Looks great!');
    $proposal->refresh();

    expect($proposal->status)->toBe(ProposalStatus::Approved);
    expect($proposal->reviewer_id)->toBe($data['kaprodi']->id);
    expect($proposal->reviewer_notes)->toBe('Looks great!');
    expect($proposal->project->fresh()->status)->toBe(ProjectStatus::Approved);
});

test('rejecting a proposal sets project to rejected', function () {
    $data = seedBlock();
    $blockService = app(PblBlockService::class);
    $proposalService = app(ProposalService::class);

    $block = $blockService->createWithTimeline([
        'study_program_id'     => $data['sp']->id,
        'academic_term_id'     => $data['term']->id,
        'schedule_template_id' => $data['template']->id,
        'name'                 => 'Reject Test',
        'course_ids'           => [$data['course1']->id],
    ]);

    $proposal = $proposalService->propose($block, $data['lecturer'], [
        'title'       => 'Rejected Project',
        'type'        => ProjectType::Internal,
        'sharing_mode' => ProjectSharingMode::Exclusive,
        'max_team_size' => 5,
    ]);

    $proposalService->review($proposal, $data['kaprodi'], ProposalStatus::Rejected, 'Needs revision.');
    $proposal->refresh();

    expect($proposal->status)->toBe(ProposalStatus::Rejected);
    expect($proposal->project->fresh()->status)->toBe(ProjectStatus::Rejected);
});

// ─── HTTP / Controller Tests ───────────────────────────────────────────────────

test('blocks index is accessible to kaprodi', function () {
    makeRoles();
    $user = User::factory()->create();
    $user->assignRole('kaprodi');

    $this->actingAs($user)->get('/blocks')->assertStatus(200);
});

test('blocks index redirects guests', function () {
    $this->get('/blocks')->assertRedirect('/login');
});

test('blocks create is accessible to the program coordinator', function () {
    makeRoles();
    $user = User::factory()->create();
    $user->assignRole('program_coordinator');
    $user->forceFill(['study_program_id' => StudyProgram::factory()->create()->id])->save();

    $this->actingAs($user)->get('/blocks/create')->assertStatus(200);
});

test('projects index is accessible to authenticated user', function () {
    makeRoles();
    $user = User::factory()->create();
    $user->assignRole('student');

    $this->actingAs($user)->get('/projects')->assertStatus(200);
});

test('store block creates block and redirects to show', function () {
    $data = seedBlock();
    $coordinator = User::factory()->create();
    $coordinator->assignRole('program_coordinator');
    $coordinator->forceFill(['study_program_id' => $data['sp']->id])->save();

    $payload = [
        'study_program_id'     => $data['sp']->id,
        'academic_term_id'     => $data['term']->id,
        'schedule_template_id' => $data['template']->id,
        'name'                 => 'HTTP Test Block',
        'course_ids'           => [$data['course1']->id],
        'lecturer_assignments' => [],
    ];

    $response = $this->actingAs($coordinator)->post('/blocks', $payload);

    $block = PblBlock::where('name', 'HTTP Test Block')->first();
    expect($block)->not->toBeNull();
    $response->assertRedirect(route('blocks.show', $block));
    expect($block->milestones()->count())->toBe(4);
});

test('student cannot create a block', function () {
    makeRoles();
    $student = User::factory()->create();
    $student->assignRole('student');

    $response = $this->actingAs($student)->post('/blocks', [
        'study_program_id'     => 1,
        'academic_term_id'     => 1,
        'schedule_template_id' => 1,
        'name'                 => 'Unauthorized',
        'course_ids'           => [1],
    ]);

    $response->assertStatus(403);
});

test('store project creates proposal and redirects to project show', function () {
    $data = seedBlock();
    $blockService = app(PblBlockService::class);

    $block = $blockService->createWithTimeline([
        'study_program_id'     => $data['sp']->id,
        'academic_term_id'     => $data['term']->id,
        'schedule_template_id' => $data['template']->id,
        'name'                 => 'Project HTTP Test',
        'course_ids'           => [$data['course1']->id],
    ]);
    BlockLecturer::create(['pbl_block_id' => $block->id, 'user_id' => $data['lecturer']->id, 'course_id' => $data['course1']->id]);

    $payload = [
        'pbl_block_id' => $block->id,
        'title'        => 'My First Project',
        'description'  => 'A test project',
        'type'         => 'internal',
        'sharing_mode' => 'exclusive',
        'max_team_size' => 5,
    ];

    $response = $this->actingAs($data['lecturer'])->post('/projects', $payload);

    $project = Project::where('title', 'My First Project')->first();
    expect($project)->not->toBeNull();
    $response->assertRedirect(route('projects.show', $project));
});

test('approve proposal via HTTP sets approved status', function () {
    $data = seedBlock();
    $blockService = app(PblBlockService::class);
    $proposalService = app(ProposalService::class);

    $block = $blockService->createWithTimeline([
        'study_program_id'     => $data['sp']->id,
        'academic_term_id'     => $data['term']->id,
        'schedule_template_id' => $data['template']->id,
        'name'                 => 'Approve HTTP Test',
        'course_ids'           => [$data['course1']->id],
    ]);

    $proposal = $proposalService->propose($block, $data['lecturer'], [
        'title'        => 'HTTP Approve Project',
        'type'         => ProjectType::Internal,
        'sharing_mode' => ProjectSharingMode::Exclusive,
        'max_team_size' => 5,
    ]);

    $coordinator = User::factory()->create();
    $coordinator->assignRole('program_coordinator');
    $coordinator->forceFill(['study_program_id' => $data['sp']->id])->save();

    $this->actingAs($coordinator)
        ->post("/proposals/{$proposal->id}/approve", ['reviewer_notes' => 'OK'])
        ->assertRedirect();

    expect($proposal->fresh()->status)->toBe(ProposalStatus::Approved);
});
