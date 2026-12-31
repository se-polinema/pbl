<?php

use App\Enums\EvidenceType;
use App\Enums\EvidenceVerificationStatus;
use App\Enums\LogbookStatus;
use App\Enums\MilestoneStatus;
use App\Enums\ProjectSharingMode;
use App\Enums\ProjectStatus;
use App\Enums\TaskColumn;
use App\Enums\TaskPriority;
use App\Enums\TeamRole;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Logbook;
use App\Models\LogbookEvidence;
use App\Models\Milestone;
use App\Models\PblBlock;
use App\Models\Project;
use App\Models\StudyProgram;
use App\Models\Task;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\AnalyticsService;
use App\Services\ContributionService;
use App\Services\PeerAssessmentService;
use Spatie\Permission\Models\Role;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    foreach (['student', 'lecturer', 'program_coordinator', 'kaprodi', 'kajur'] as $r) {
        Role::firstOrCreate(['name' => $r, 'guard_name' => 'web']);
    }
});

function makeBlock6(): array
{
    $dept     = Department::factory()->create();
    $program  = StudyProgram::factory()->create(['department_id' => $dept->id]);
    $term     = \App\Models\AcademicTerm::factory()->create();
    $template = \App\Models\ScheduleTemplate::factory()->create(['total_weeks' => 16]);
    $block    = PblBlock::factory()->create([
        'study_program_id'     => $program->id,
        'academic_term_id'     => $term->id,
        'schedule_template_id' => $template->id,
    ]);
    $milestone = Milestone::factory()->create([
        'pbl_block_id' => $block->id,
        'label'        => 'Proposal',
        'due_date'     => '2025-09-29',
        'week_offset'  => 4,
        'sort_order'   => 1,
        'is_gate'      => true,
        'is_proposal'  => true,
        'weight'       => 15,
        'status'       => MilestoneStatus::Open,
    ]);
    $project = Project::factory()->create([
        'pbl_block_id' => $block->id,
        'status'       => ProjectStatus::Approved,
        'sharing_mode' => ProjectSharingMode::Exclusive,
    ]);
    $team = Team::factory()->create([
        'pbl_block_id' => $block->id,
        'project_id'   => $project->id,
        'max_members'  => 5,
    ]);
    $u1 = User::factory()->create();
    $u1->assignRole('student');
    $u2 = User::factory()->create();
    $u2->assignRole('student');
    TeamMember::create(['team_id' => $team->id, 'user_id' => $u1->id, 'role' => TeamRole::Leader, 'joined_at' => now()]);
    TeamMember::create(['team_id' => $team->id, 'user_id' => $u2->id, 'role' => TeamRole::Member, 'joined_at' => now()]);
    Enrollment::create(['pbl_block_id' => $block->id, 'user_id' => $u1->id, 'class_name' => '3B', 'enrolled_at' => now()]);
    Enrollment::create(['pbl_block_id' => $block->id, 'user_id' => $u2->id, 'class_name' => '3B', 'enrolled_at' => now()]);

    return compact('block', 'team', 'milestone', 'u1', 'u2', 'program', 'dept');
}

it('submits a peer assessment between two team members', function () {
    ['team' => $team, 'milestone' => $m, 'u1' => $u1, 'u2' => $u2] = makeBlock6();
    $svc = app(PeerAssessmentService::class);

    $pa = $svc->submitPeer($m, $u1, $u2, $team, [
        'contribution' => 4, 'communication' => 3, 'quality' => 4, 'comment' => 'Bagus',
    ]);

    expect($pa->evaluator_id)->toBe($u1->id)
        ->and($pa->evaluatee_id)->toBe($u2->id)
        ->and((float) $pa->total_score)->toBeGreaterThan(0);
});

it('prevents self-rating in peer assessment', function () {
    ['team' => $team, 'milestone' => $m, 'u1' => $u1] = makeBlock6();
    $svc = app(PeerAssessmentService::class);

    expect(fn () => $svc->submitPeer($m, $u1, $u1, $team, [
        'contribution' => 3, 'communication' => 3, 'quality' => 3,
    ]))->toThrow(\DomainException::class);
});

it('prevents non-member from submitting peer assessment', function () {
    ['team' => $team, 'milestone' => $m, 'u2' => $u2] = makeBlock6();
    $outsider = User::factory()->create();
    $outsider->assignRole('student');
    $svc = app(PeerAssessmentService::class);

    expect(fn () => $svc->submitPeer($m, $outsider, $u2, $team, [
        'contribution' => 3, 'communication' => 3, 'quality' => 3,
    ]))->toThrow(\DomainException::class);
});

it('updates existing peer assessment on re-submit', function () {
    ['team' => $team, 'milestone' => $m, 'u1' => $u1, 'u2' => $u2] = makeBlock6();
    $svc = app(PeerAssessmentService::class);

    $svc->submitPeer($m, $u1, $u2, $team, ['contribution' => 2, 'communication' => 2, 'quality' => 2]);
    $pa2 = $svc->submitPeer($m, $u1, $u2, $team, ['contribution' => 4, 'communication' => 4, 'quality' => 4]);

    expect(\App\Models\PeerAssessment::count())->toBe(1)
        ->and($pa2->responses['contribution'])->toBe(4);
});

it('submits a self assessment', function () {
    ['team' => $team, 'milestone' => $m, 'u1' => $u1] = makeBlock6();
    $svc = app(PeerAssessmentService::class);

    $sa = $svc->submitSelf($m, $u1, $team, ['contribution' => 3, 'communication' => 3, 'quality' => 3]);

    expect($sa->user_id)->toBe($u1->id)
        ->and((float) $sa->total_score)->toBeGreaterThan(0);
});

it('submits a reflection', function () {
    ['team' => $team, 'milestone' => $m, 'u1' => $u1] = makeBlock6();
    $svc = app(PeerAssessmentService::class);

    $r = $svc->submitReflection($m, $u1, $team, [
        'what_went_well'   => 'Semua lancar',
        'what_to_improve'  => 'Koordinasi',
        'learning_outcome' => 'Banyak ilmu',
        'rating'           => 4,
    ]);

    expect($r->user_id)->toBe($u1->id)
        ->and($r->responses['rating'])->toBe(4);
});

it('reflection requires all three required fields', function () {
    ['team' => $team, 'milestone' => $m, 'u1' => $u1] = makeBlock6();
    $svc = app(PeerAssessmentService::class);

    expect(fn () => $svc->submitReflection($m, $u1, $team, [
        'what_went_well'  => 'OK',
        'what_to_improve' => 'Nothing',
        // learning_outcome missing
    ]))->toThrow(\DomainException::class);
});

it('completion_status tracks peer/self/reflection flags correctly', function () {
    ['team' => $team, 'milestone' => $m, 'u1' => $u1, 'u2' => $u2] = makeBlock6();
    $svc = app(PeerAssessmentService::class);

    $before = collect($svc->completionStatus($m, $team))->firstWhere('user_id', $u1->id);
    expect($before['peer_done'])->toBeFalse()
        ->and($before['self_done'])->toBeFalse();

    $svc->submitPeer($m, $u1, $u2, $team, ['contribution' => 3, 'communication' => 3, 'quality' => 3]);
    $svc->submitSelf($m, $u1, $team, ['contribution' => 3, 'communication' => 3, 'quality' => 3]);

    $after = collect($svc->completionStatus($m, $team))->firstWhere('user_id', $u1->id);
    expect($after['peer_done'])->toBeTrue()
        ->and($after['self_done'])->toBeTrue()
        ->and($after['reflection_done'])->toBeFalse();
});

it('recomputes contribution with logbook hours and tasks', function () {
    ['team' => $team, 'milestone' => $m, 'u1' => $u1] = makeBlock6();

    $logbook = Logbook::create([
        'team_id'      => $team->id,
        'user_id'      => $u1->id,
        'milestone_id' => $m->id,
        'week'         => 1,
        'activity'     => 'test',
        'hours'        => 4.0,
        'status'       => LogbookStatus::Verified,
        'submitted_at' => now(),
        'locked_at'    => now(),
        'verified_at'  => now(),
    ]);
    LogbookEvidence::create([
        'logbook_id'          => $logbook->id,
        'type'                => EvidenceType::Url,
        'ref'                 => 'https://example.com',
        'verification_status' => EvidenceVerificationStatus::Verified,
    ]);
    Task::create([
        'team_id'        => $team->id,
        'milestone_id'   => $m->id,
        'title'          => 'Task 1',
        'column'         => TaskColumn::Done,
        'priority'       => TaskPriority::Medium,
        'sort_order'     => 1,
        'assigned_to_id' => $u1->id,
    ]);

    app(ContributionService::class)->recompute($team);

    $c = \App\Models\Contribution::where('team_id', $team->id)->where('user_id', $u1->id)->first();
    expect($c)->not->toBeNull()
        ->and((float) $c->logbook_hours)->toBe(4.0)
        ->and($c->tasks_completed)->toBe(1);
});

it('contribution_factor is clamped to minimum 0.5', function () {
    ['team' => $team, 'u1' => $u1] = makeBlock6();
    app(ContributionService::class)->recompute($team);
    $c = \App\Models\Contribution::where('team_id', $team->id)->where('user_id', $u1->id)->first();
    expect((float) $c->contribution_factor)->toBeGreaterThanOrEqual(0.5);
});

it('contribution_factor is clamped to maximum 1.5', function () {
    ['team' => $team, 'u1' => $u1] = makeBlock6();
    app(ContributionService::class)->recompute($team);
    $c = \App\Models\Contribution::where('team_id', $team->id)->where('user_id', $u1->id)->first();
    expect((float) $c->contribution_factor)->toBeLessThanOrEqual(1.5);
});

it('individual_grade applies contribution_factor to project grade', function () {
    ['team' => $team, 'u1' => $u1] = makeBlock6();
    app(ContributionService::class)->recompute($team);
    $grade = app(ContributionService::class)->individualGrade($team, $u1, 80.0);
    expect($grade)->toBeFloat()
        ->and($grade)->toBeLessThanOrEqual(100.0)
        ->and($grade)->toBeGreaterThanOrEqual(0.0);
});

it('analytics block_summary returns expected structure', function () {
    ['block' => $block] = makeBlock6();
    $summary = app(AnalyticsService::class)->blockSummary($block);

    expect($summary['total_teams'])->toBe(1)
        ->and($summary)->toHaveKeys(['avg_cpmk_score', 'avg_cpl_score', 'milestones', 'cpmk_attainments']);
});

it('analytics program_summary returns expected structure', function () {
    ['block' => $block, 'program' => $program] = makeBlock6();
    $summary = app(AnalyticsService::class)->programSummary($program);

    expect($summary)->toHaveKeys(['total_blocks', 'total_students', 'cpl_attainments'])
        ->and($summary['total_blocks'])->toBeGreaterThanOrEqual(1);
});

it('analytics department_summary groups by program', function () {
    ['dept' => $dept] = makeBlock6();
    $summary = app(AnalyticsService::class)->departmentSummary($dept);

    expect($summary)->toHaveKey('programs')
        ->and($summary['programs'])->toBeArray();
});

it('peer score averages across multiple raters', function () {
    ['team' => $team, 'milestone' => $m, 'u1' => $u1, 'u2' => $u2, 'block' => $block] = makeBlock6();

    $u3 = User::factory()->create();
    $u3->assignRole('student');
    TeamMember::create(['team_id' => $team->id, 'user_id' => $u3->id, 'role' => TeamRole::Member, 'joined_at' => now()]);
    Enrollment::create(['pbl_block_id' => $block->id, 'user_id' => $u3->id, 'class_name' => '3B', 'enrolled_at' => now()]);

    $svc = app(PeerAssessmentService::class);
    $svc->submitPeer($m, $u1, $u2, $team, ['contribution' => 4, 'communication' => 4, 'quality' => 4]);
    $svc->submitPeer($m, $u3, $u2, $team, ['contribution' => 2, 'communication' => 2, 'quality' => 2]);

    app(ContributionService::class)->recompute($team);
    $c = \App\Models\Contribution::where('team_id', $team->id)->where('user_id', $u2->id)->first();

    expect($c->peer_score)->not->toBeNull()
        ->and((float) $c->peer_score)->toBeGreaterThan(0);
});
