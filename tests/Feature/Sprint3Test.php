<?php

use App\Enums\FeedbackStatus;
use App\Enums\GateStatus;
use App\Enums\MilestoneStatus;
use App\Enums\TaskColumn;
use App\Enums\TaskPriority;
use App\Enums\TeamRole;
use App\Enums\TeamStatus;
use App\Models\AcademicTerm;
use App\Models\BlockLecturer;
use App\Models\ChecklistItem;
use App\Models\Course;
use App\Models\DeliverableTemplate;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Milestone;
use App\Models\MilestoneFeedback;
use App\Models\MilestoneGate;
use App\Models\PblBlock;
use App\Models\ScheduleTemplate;
use App\Models\StudyProgram;
use App\Models\Task;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\MilestoneService;
use App\Services\PblBlockService;
use App\Services\TaskService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

// ─── Helpers ──────────────────────────────────────────────────────────────────

function makeRoles3(): void
{
    foreach (['student', 'lecturer', 'program_coordinator', 'kaprodi', 'kajur'] as $r) {
        Role::firstOrCreate(['name' => $r, 'guard_name' => 'web']);
    }
}

function seedEnv3(): array
{
    makeRoles3();

    $dept     = Department::factory()->create(['code' => 'JTI', 'name' => 'JTI', 'short_name' => 'JTI']);
    $sp       = StudyProgram::factory()->create(['department_id' => $dept->id, 'code' => 'TI', 'name' => 'TI', 'short_name' => 'TI', 'level' => 'D4']);
    $term     = AcademicTerm::factory()->create(['start_date' => '2025-09-01', 'end_date' => '2026-01-31', 'is_active' => true]);
    $template = ScheduleTemplate::factory()->create(['total_weeks' => 16, 'is_default' => true]);
    $template->milestones()->createMany([
        ['label' => 'Proposal',    'week_offset' => 4,  'sort_order' => 1, 'is_gate' => true,  'is_proposal' => true,  'is_defense' => false, 'weight' => 15.00],
        ['label' => 'Milestone 1', 'week_offset' => 8,  'sort_order' => 2, 'is_gate' => true,  'is_proposal' => false, 'is_defense' => false, 'weight' => 20.00],
        ['label' => 'Milestone 2', 'week_offset' => 12, 'sort_order' => 3, 'is_gate' => false, 'is_proposal' => false, 'is_defense' => false, 'weight' => 25.00],
        ['label' => 'Defense',     'week_offset' => 16, 'sort_order' => 4, 'is_gate' => true,  'is_proposal' => false, 'is_defense' => true,  'weight' => 40.00],
    ]);

    $course   = Course::factory()->create(['study_program_id' => $sp->id, 'code' => 'TI601', 'is_pbl' => true]);
    $lecturer = User::factory()->create();
    $lecturer->assignRole('lecturer');
    $student  = User::factory()->create(['nim' => '2241720001']);
    $student->assignRole('student');

    $block = app(PblBlockService::class)->createWithTimeline([
        'study_program_id'     => $sp->id,
        'academic_term_id'     => $term->id,
        'schedule_template_id' => $template->id,
        'name'                 => 'Blok TI Ganjil 2025',
        'course_ids'           => [$course->id],
    ]);

    Enrollment::create(['pbl_block_id' => $block->id, 'user_id' => $student->id, 'enrolled_at' => now()]);

    $team = Team::factory()->forBlock($block->id)->create(['status' => TeamStatus::Active]);
    TeamMember::create(['team_id' => $team->id, 'user_id' => $student->id, 'role' => TeamRole::Leader, 'joined_at' => now()]);

    $milestone = $block->milestones()->where('is_proposal', true)->first();

    BlockLecturer::create(['pbl_block_id' => $block->id, 'user_id' => $lecturer->id, 'course_id' => Course::factory()->create()->id]);

    return compact('block', 'lecturer', 'student', 'team', 'milestone');
}

// ─── Gate Tests ───────────────────────────────────────────────────────────────

it('opens a milestone and creates gates for all teams', function () {
    $env     = seedEnv3();
    $service = app(MilestoneService::class);

    $service->openMilestone($env['milestone']);

    $env['milestone']->refresh();
    expect($env['milestone']->status)->toBe(MilestoneStatus::Open);

    $gate = MilestoneGate::where('milestone_id', $env['milestone']->id)
        ->where('team_id', $env['team']->id)
        ->first();
    expect($gate)->not->toBeNull()
        ->and($gate->status)->toBe(GateStatus::Pending);
});

it('approves a gate for a team', function () {
    $env     = seedEnv3();
    $service = app(MilestoneService::class);

    $service->openMilestone($env['milestone']);
    $gate = MilestoneGate::where('milestone_id', $env['milestone']->id)->where('team_id', $env['team']->id)->first();

    $updated = $service->approveGate($gate, $env['lecturer'], 'Proposal oke');

    expect($updated->status)->toBe(GateStatus::Approved)
        ->and($updated->approved_by_id)->toBe($env['lecturer']->id)
        ->and($updated->notes)->toBe('Proposal oke');
});

it('rejects a gate for a team', function () {
    $env     = seedEnv3();
    $service = app(MilestoneService::class);

    $service->openMilestone($env['milestone']);
    $gate = MilestoneGate::where('milestone_id', $env['milestone']->id)->where('team_id', $env['team']->id)->first();

    $updated = $service->rejectGate($gate, $env['lecturer'], 'Kurang detail');

    expect($updated->status)->toBe(GateStatus::Rejected)
        ->and($updated->notes)->toBe('Kurang detail');
});

it('prevents closing milestone when not all gates approved', function () {
    $env     = seedEnv3();
    $service = app(MilestoneService::class);

    $service->openMilestone($env['milestone']);
    // Gate is still pending

    expect(fn () => $service->closeMilestone($env['milestone']))
        ->toThrow(\DomainException::class, 'belum disetujui');
});

it('closes milestone when all gates approved', function () {
    $env     = seedEnv3();
    $service = app(MilestoneService::class);

    $service->openMilestone($env['milestone']);
    $gate = MilestoneGate::where('milestone_id', $env['milestone']->id)->where('team_id', $env['team']->id)->first();
    $service->approveGate($gate, $env['lecturer']);

    $closed = $service->closeMilestone($env['milestone']);

    expect($closed->status)->toBe(MilestoneStatus::Closed);
});

it('student cannot approve a gate', function () {
    $env     = seedEnv3();
    $service = app(MilestoneService::class);

    $service->openMilestone($env['milestone']);
    $gate = MilestoneGate::where('milestone_id', $env['milestone']->id)->where('team_id', $env['team']->id)->first();

    expect(fn () => $service->approveGate($gate, $env['student']))
        ->toThrow(\DomainException::class, 'dosen');
});

it('prevents closing gated milestone with rejected gate', function () {
    $env     = seedEnv3();
    $service = app(MilestoneService::class);

    $service->openMilestone($env['milestone']);
    $gate = MilestoneGate::where('milestone_id', $env['milestone']->id)->where('team_id', $env['team']->id)->first();
    $service->rejectGate($gate, $env['lecturer']);

    expect(fn () => $service->closeMilestone($env['milestone']))
        ->toThrow(\DomainException::class, 'belum disetujui');
});

// ─── Task Tests ───────────────────────────────────────────────────────────────

it('creates a task and assigns to column todo by default', function () {
    $env     = seedEnv3();
    $service = app(TaskService::class);

    $task = $service->create($env['team'], $env['milestone'], ['title' => 'Tugas pertama']);

    expect($task)->toBeInstanceOf(Task::class)
        ->and($task->column)->toBe(TaskColumn::Todo)
        ->and($task->priority)->toBe(TaskPriority::Medium)
        ->and($task->sort_order)->toBe(0);
});

it('moves a task to a different column', function () {
    $env     = seedEnv3();
    $service = app(TaskService::class);

    $task = $service->create($env['team'], $env['milestone'], ['title' => 'Task X']);
    $moved = $service->move($task, TaskColumn::InProgress, 0);

    expect($moved->column)->toBe(TaskColumn::InProgress);
});

it('reorders tasks within a column', function () {
    $env     = seedEnv3();
    $service = app(TaskService::class);

    $t1 = $service->create($env['team'], $env['milestone'], ['title' => 'Task 1']);
    $t2 = $service->create($env['team'], $env['milestone'], ['title' => 'Task 2']);
    $t3 = $service->create($env['team'], $env['milestone'], ['title' => 'Task 3']);

    $service->reorder($env['team'], [$t3->id, $t1->id, $t2->id]);

    expect(Task::find($t3->id)->sort_order)->toBe(0)
        ->and(Task::find($t1->id)->sort_order)->toBe(1)
        ->and(Task::find($t2->id)->sort_order)->toBe(2);
});

it('soft deletes a task', function () {
    $env     = seedEnv3();
    $service = app(TaskService::class);

    $task = $service->create($env['team'], $env['milestone'], ['title' => 'To delete']);
    $service->delete($task);

    expect(Task::find($task->id))->toBeNull()
        ->and(Task::withTrashed()->find($task->id))->not->toBeNull();
});

// ─── Checklist Tests ──────────────────────────────────────────────────────────

it('toggles checklist item completion on and off', function () {
    $env     = seedEnv3();
    $service = app(MilestoneService::class);

    $tpl  = DeliverableTemplate::create(['milestone_id' => $env['milestone']->id, 'title' => 'Tpl']);
    $item = ChecklistItem::create(['deliverable_template_id' => $tpl->id, 'label' => 'Item A', 'sort_order' => 1]);

    // Toggle on
    $completion = $service->toggleChecklist($item, $env['team'], $env['student']);
    expect($completion)->not->toBeNull();

    // Toggle off
    $result = $service->toggleChecklist($item, $env['team'], $env['student']);
    expect($result)->toBeNull();
});

it('checklist_progress returns correct total and completed counts', function () {
    $env     = seedEnv3();
    $service = app(MilestoneService::class);

    $tpl  = DeliverableTemplate::create(['milestone_id' => $env['milestone']->id, 'title' => 'Tpl']);
    $i1   = ChecklistItem::create(['deliverable_template_id' => $tpl->id, 'label' => 'A', 'sort_order' => 1]);
    $i2   = ChecklistItem::create(['deliverable_template_id' => $tpl->id, 'label' => 'B', 'sort_order' => 2]);
    $i3   = ChecklistItem::create(['deliverable_template_id' => $tpl->id, 'label' => 'C', 'sort_order' => 3]);

    $service->toggleChecklist($i1, $env['team'], $env['student']);
    $service->toggleChecklist($i2, $env['team'], $env['student']);

    $progress = $service->checklistProgress($env['milestone'], $env['team']);

    expect($progress['total'])->toBe(3)
        ->and($progress['completed'])->toBe(2)
        ->and($progress['all_done'])->toBeFalse();
});

// ─── Feedback Tests ───────────────────────────────────────────────────────────

it('adds feedback to a milestone for a team', function () {
    $env     = seedEnv3();
    $service = app(MilestoneService::class);

    $fb = $service->addFeedback($env['milestone'], $env['team'], $env['lecturer'], 'Perlu perbaikan laporan.');

    expect($fb)->toBeInstanceOf(MilestoneFeedback::class)
        ->and($fb->status)->toBe(FeedbackStatus::Open)
        ->and($fb->content)->toBe('Perlu perbaikan laporan.');
});

it('acknowledges feedback as team member', function () {
    $env     = seedEnv3();
    $service = app(MilestoneService::class);

    $fb = $service->addFeedback($env['milestone'], $env['team'], $env['lecturer'], 'Fix ini dan itu.');
    $updated = $service->acknowledgeFeedback($fb, $env['student']);

    expect($updated->status)->toBe(FeedbackStatus::Acknowledged)
        ->and($updated->acknowledged_at)->not->toBeNull();
});

it('resolves feedback as a team member', function () {
    $env     = seedEnv3();
    $service = app(MilestoneService::class);

    $fb = $service->addFeedback($env['milestone'], $env['team'], $env['lecturer'], 'Sudah diperbaiki?');
    $updated = $service->resolveFeedback($fb, $env['student']);

    expect($updated->status)->toBe(FeedbackStatus::Resolved)
        ->and($updated->resolved_at)->not->toBeNull();
});
