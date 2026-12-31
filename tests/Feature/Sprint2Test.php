<?php

use App\Enums\ProjectSharingMode;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Enums\TeamJoinMode;
use App\Enums\TeamRole;
use App\Enums\TeamStatus;
use App\Models\AcademicTerm;
use App\Models\BlockLecturer;
use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\PblBlock;
use App\Models\Project;
use App\Models\ScheduleTemplate;
use App\Models\StudyProgram;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\PblBlockService;
use App\Services\TeamService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

// ─── Helpers ──────────────────────────────────────────────────────────────────

function makeRoles2(): void
{
    foreach (['student', 'lecturer', 'program_coordinator', 'kaprodi', 'kajur'] as $r) {
        Role::firstOrCreate(['name' => $r, 'guard_name' => 'web']);
    }
}

function seedEnv(): array
{
    makeRoles2();

    $dept     = Department::factory()->create(['code' => 'JTI', 'name' => 'JTI', 'short_name' => 'JTI']);
    $sp       = StudyProgram::factory()->create(['department_id' => $dept->id, 'code' => 'TI', 'name' => 'TI', 'short_name' => 'TI', 'level' => 'D4']);
    $term     = AcademicTerm::factory()->create(['start_date' => '2025-09-01', 'end_date' => '2026-01-31', 'is_active' => true]);
    $template = ScheduleTemplate::factory()->create(['total_weeks' => 16, 'is_default' => true]);
    $template->milestones()->createMany([
        ['label' => 'Proposal',       'week_offset' => 4,  'sort_order' => 1, 'is_gate' => true, 'is_proposal' => true,  'is_defense' => false, 'weight' => 15.00],
        ['label' => 'Milestone 1',    'week_offset' => 8,  'sort_order' => 2, 'is_gate' => true, 'is_proposal' => false, 'is_defense' => false, 'weight' => 20.00],
        ['label' => 'Milestone 2',    'week_offset' => 12, 'sort_order' => 3, 'is_gate' => true, 'is_proposal' => false, 'is_defense' => false, 'weight' => 25.00],
        ['label' => 'Defense & Expo', 'week_offset' => 16, 'sort_order' => 4, 'is_gate' => true, 'is_proposal' => false, 'is_defense' => true,  'weight' => 40.00],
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

    $project = Project::create([
        'pbl_block_id'    => $block->id,
        'title'           => 'Proyek Alpha',
        'slug'            => 'proyek-alpha',
        'type'            => ProjectType::Internal,
        'sharing_mode'    => ProjectSharingMode::Exclusive,
        'max_team_size'   => 5,
        'max_teams'       => 1,
        'proposed_by_id'  => $student->id,
        'proposed_by_role'=> 'student',
        'status'          => ProjectStatus::Approved,
    ]);

    return compact('block', 'lecturer', 'student', 'project');
}

// ─── Team Creation ────────────────────────────────────────────────────────────

test('student can create a team and becomes leader', function () {
    $env     = seedEnv();
    $service = app(TeamService::class);

    $team = $service->create($env['block'], $env['student'], [
        'name'      => 'Tim Alpha',
        'join_mode' => TeamJoinMode::Open,
    ]);

    expect($team)->toBeInstanceOf(Team::class)
        ->and($team->name)->toBe('Tim Alpha')
        ->and($team->status)->toBe(TeamStatus::Forming);

    $leader = TeamMember::where('team_id', $team->id)->where('user_id', $env['student']->id)->first();
    expect($leader)->not->toBeNull()
        ->and($leader->role)->toBe(TeamRole::Leader);
});

test('student cannot create two teams in the same block', function () {
    $env     = seedEnv();
    $service = app(TeamService::class);

    $service->create($env['block'], $env['student'], ['name' => 'Tim 1', 'join_mode' => TeamJoinMode::Open]);

    expect(fn () => $service->create($env['block'], $env['student'], ['name' => 'Tim 2', 'join_mode' => TeamJoinMode::Open]))
        ->toThrow(\DomainException::class, 'sudah tergabung');
});

// ─── Join ─────────────────────────────────────────────────────────────────────

test('enrolled student can join an open team', function () {
    $env      = seedEnv();
    $service  = app(TeamService::class);
    $leader   = User::factory()->create();
    $leader->assignRole('student');
    Enrollment::create(['pbl_block_id' => $env['block']->id, 'user_id' => $leader->id, 'enrolled_at' => now()]);

    $team = $service->create($env['block'], $leader, ['name' => 'Tim Beta', 'join_mode' => TeamJoinMode::Open]);
    $member = $service->join($team, $env['student']);

    expect($member->role)->toBe(TeamRole::Member)
        ->and($member->user_id)->toBe($env['student']->id);
});

test('student cannot join a lecturer_assign team directly', function () {
    $env     = seedEnv();
    $service = app(TeamService::class);

    $team = Team::factory()->forBlock($env['block']->id)->lecturerAssign()->create();

    expect(fn () => $service->join($team, $env['student']))
        ->toThrow(\DomainException::class, 'tidak menerima anggota');
});

test('student cannot join a full team', function () {
    $env     = seedEnv();
    $service = app(TeamService::class);

    $team = Team::factory()->forBlock($env['block']->id)->create(['max_members' => 1]);
    // Fill the one slot via TeamMember directly (bypass service to test isFull)
    TeamMember::create(['team_id' => $team->id, 'user_id' => $env['lecturer']->id, 'role' => TeamRole::Leader, 'joined_at' => now()]);

    expect(fn () => $service->join($team, $env['student']))
        ->toThrow(\DomainException::class, 'penuh');
});

test('unenrolled student cannot join a team', function () {
    $env      = seedEnv();
    $service  = app(TeamService::class);
    $outsider = User::factory()->create();
    $outsider->assignRole('student');

    $team = Team::factory()->forBlock($env['block']->id)->create();

    expect(fn () => $service->join($team, $outsider))
        ->toThrow(\DomainException::class, 'tidak terdaftar');
});

// ─── Assign Member (staff) ────────────────────────────────────────────────────

test('lecturer can assign enrolled student to team', function () {
    $env     = seedEnv();
    $service = app(TeamService::class);

    $team   = Team::factory()->forBlock($env['block']->id)->create();
    BlockLecturer::create(['pbl_block_id' => $env['block']->id, 'user_id' => $env['lecturer']->id, 'course_id' => Course::factory()->create()->id]);
    $member = $service->assignMember($team, $env['student'], $env['lecturer']);

    expect($member->role)->toBe(TeamRole::Member);
});

test('non-staff cannot use assignMember', function () {
    $env      = seedEnv();
    $service  = app(TeamService::class);
    $imposter = User::factory()->create();
    $imposter->assignRole('student');

    $team = Team::factory()->forBlock($env['block']->id)->create();

    expect(fn () => $service->assignMember($team, $env['student'], $imposter))
        ->toThrow(\DomainException::class, 'Hanya dosen');
});

// ─── Remove Member ────────────────────────────────────────────────────────────

test('removing leader when alone throws', function () {
    $env     = seedEnv();
    $service = app(TeamService::class);

    $team = $service->create($env['block'], $env['student'], ['name' => 'Solo', 'join_mode' => TeamJoinMode::Open]);

    expect(fn () => $service->removeMember($team, $env['student']))
        ->toThrow(\DomainException::class, 'leader satu-satunya');
});

test('removing leader promotes next member', function () {
    $env      = seedEnv();
    $service  = app(TeamService::class);
    $student2 = User::factory()->create();
    $student2->assignRole('student');
    Enrollment::create(['pbl_block_id' => $env['block']->id, 'user_id' => $student2->id, 'enrolled_at' => now()]);

    $team = $service->create($env['block'], $env['student'], ['name' => 'Tim Promo', 'join_mode' => TeamJoinMode::Open]);
    $service->join($team, $student2);
    $service->removeMember($team, $env['student']);

    $newLeader = TeamMember::where('team_id', $team->id)->where('role', TeamRole::Leader)->first();
    expect($newLeader?->user_id)->toBe($student2->id);
});

// ─── Transfer Leadership ──────────────────────────────────────────────────────

test('leadership can be transferred to existing member', function () {
    $env      = seedEnv();
    $service  = app(TeamService::class);
    $student2 = User::factory()->create();
    $student2->assignRole('student');
    Enrollment::create(['pbl_block_id' => $env['block']->id, 'user_id' => $student2->id, 'enrolled_at' => now()]);

    $team = $service->create($env['block'], $env['student'], ['name' => 'Tim Transfer', 'join_mode' => TeamJoinMode::Open]);
    $service->join($team, $student2);
    $service->transferLeadership($team, $student2);

    $newLeader = TeamMember::where('team_id', $team->id)->where('role', TeamRole::Leader)->first();
    expect($newLeader?->user_id)->toBe($student2->id);
});

test('cannot transfer leadership to non-member', function () {
    $env      = seedEnv();
    $service  = app(TeamService::class);
    $outsider = User::factory()->create();

    $team = $service->create($env['block'], $env['student'], ['name' => 'Tim X', 'join_mode' => TeamJoinMode::Open]);

    expect(fn () => $service->transferLeadership($team, $outsider))
        ->toThrow(\DomainException::class, 'bukan anggota');
});

// ─── Assign Project ───────────────────────────────────────────────────────────

test('team can be assigned an approved project', function () {
    $env     = seedEnv();
    $service = app(TeamService::class);

    $team = $service->create($env['block'], $env['student'], ['name' => 'Tim Project', 'join_mode' => TeamJoinMode::Open]);
    $service->assignProject($team, $env['project']);

    $team->refresh();
    expect($team->project_id)->toBe($env['project']->id)
        ->and($team->status)->toBe(TeamStatus::Active);
});

test('exclusive project cannot be assigned to two teams', function () {
    $env      = seedEnv();
    $service  = app(TeamService::class);
    $student2 = User::factory()->create();
    $student2->assignRole('student');
    Enrollment::create(['pbl_block_id' => $env['block']->id, 'user_id' => $student2->id, 'enrolled_at' => now()]);

    $team1 = $service->create($env['block'], $env['student'], ['name' => 'Tim A', 'join_mode' => TeamJoinMode::Open]);
    $service->assignProject($team1, $env['project']);

    // team2 needs a different student as creator who is enrolled and not in a team
    $team2 = Team::factory()->forBlock($env['block']->id)->create(['status' => TeamStatus::Forming]);

    expect(fn () => $service->assignProject($team2, $env['project']))
        ->toThrow(\DomainException::class, 'eksklusif');
});
