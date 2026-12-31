<?php

use App\Enums\ProjectStatus;
use App\Enums\ProjectVisibility;
use App\Models\BlockLecturer;
use App\Models\Course;
use App\Models\Logbook;
use App\Models\Milestone;
use App\Models\PblBlock;
use App\Models\Project;
use App\Models\ProjectComment;
use App\Models\ProjectShowcase;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Notifications\LogbookVerified;
use App\Notifications\NotificationTypes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    foreach (['student', 'lecturer', 'program_coordinator', 'kaprodi', 'kajur'] as $r) {
        Role::firstOrCreate(['name' => $r, 'guard_name' => 'web']);
    }
});

// ── 1. Blocks index (page size 15) ────────────────────────────────────────

it('blocks index returns page 2 when more than 15 blocks exist', function () {
    $user = User::factory()->create();
    $user->assignRole('lecturer');

    // 17 blocks spans two pages
    $course = Course::factory()->create();
    PblBlock::factory()->count(17)->create()->each(fn (PblBlock $block) => BlockLecturer::create(
        ['pbl_block_id' => $block->id, 'user_id' => $user->id, 'course_id' => $course->id]
    ));

    $this->actingAs($user)
        ->get(route('blocks.index', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('Blocks/Index')
            ->where('blocks.current_page', 2)
            ->where('blocks.last_page', fn ($v) => $v >= 2)
            ->has('blocks.data')
        );
});

// ── 2. Projects index (page size 15) ──────────────────────────────────────

it('projects index returns page 2 when more than 15 projects exist', function () {
    $user = User::factory()->create();
    $user->assignRole('lecturer');

    $block = PblBlock::factory()->create();
    BlockLecturer::create(['pbl_block_id' => $block->id, 'user_id' => $user->id, 'course_id' => Course::factory()->create()->id]);
    Project::factory()->count(17)->create(['pbl_block_id' => $block->id]);

    $this->actingAs($user)
        ->get(route('projects.index', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('Projects/Index')
            ->where('projects.current_page', 2)
            ->where('projects.last_page', fn ($v) => $v >= 2)
            ->has('projects.data')
        );
});

// ── 3. Teams index (page size 15) ─────────────────────────────────────────

it('teams index returns page 2 when more than 15 teams exist', function () {
    $user = User::factory()->create();
    $user->assignRole('lecturer');

    $block = PblBlock::factory()->create();
    BlockLecturer::create(['pbl_block_id' => $block->id, 'user_id' => $user->id, 'course_id' => Course::factory()->create()->id]);
    Team::factory()->count(17)->create(['pbl_block_id' => $block->id]);

    $this->actingAs($user)
        ->get(route('teams.index', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('Teams/Index')
            ->where('teams.current_page', 2)
            ->where('teams.last_page', fn ($v) => $v >= 2)
            ->has('teams.data')
        );
});

// ── 4. Teams index with block_id filter preserved across pages ─────────────

it('teams index page 2 respects block_id filter', function () {
    $user = User::factory()->create();
    $user->assignRole('lecturer');

    $block  = PblBlock::factory()->create();
    $other  = PblBlock::factory()->create();

    // 20 teams for $block (will span 2 pages of 15), 5 for $other
    BlockLecturer::create(['pbl_block_id' => $block->id, 'user_id' => $user->id, 'course_id' => Course::factory()->create()->id]);
    Team::factory()->count(20)->create(['pbl_block_id' => $block->id]);
    Team::factory()->count(5)->create(['pbl_block_id'  => $other->id]);

    $this->actingAs($user)
        ->get(route('teams.index', ['block_id' => $block->id, 'page' => 2]))
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('Teams/Index')
            ->where('teams.current_page', 2)
            ->where('teams.last_page', fn ($v) => $v >= 2)
        );
});

// ── 5. Logbooks index (page size 20) ──────────────────────────────────────

it('logbook index returns page 2 when team has more than 20 logbooks', function () {
    $user = User::factory()->create();
    $user->assignRole('student');

    $block     = PblBlock::factory()->create();
    $team      = Team::factory()->create(['pbl_block_id' => $block->id]);
    $milestone = Milestone::factory()->create(['pbl_block_id' => $block->id]);

    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $user->id]);

    Logbook::factory()->count(22)->create([
        'team_id'      => $team->id,
        'user_id'      => $user->id,
        'milestone_id' => $milestone->id,
    ]);

    $this->actingAs($user)
        ->get(route('logbooks.index', ['team' => $team->id, 'page' => 2]))
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('Logbook/Index')
            ->where('logbooks.current_page', 2)
            ->where('logbooks.last_page', fn ($v) => $v >= 2)
            ->has('logbooks.data')
        );
});

// ── 6. Notifications index (page size 20) ─────────────────────────────────

it('notifications index returns page 2 when user has more than 20 notifications', function () {
    $user = User::factory()->create();
    $user->assignRole('student');

    $rows = [];
    for ($i = 0; $i < 25; $i++) {
        $rows[] = [
            'id'              => (string) Str::uuid(),
            'type'            => NotificationTypes::aliasFor(LogbookVerified::class),
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id'   => $user->id,
            'data'            => json_encode(['message' => 'Logbook #' . ($i + 1) . ' diverifikasi.']),
            'read_at'         => null,
            'created_at'      => now()->subMinutes(25 - $i)->toDateTimeString(),
            'updated_at'      => now()->subMinutes(25 - $i)->toDateTimeString(),
        ];
    }
    DB::table('notifications')->insert($rows);

    $this->actingAs($user)
        ->get(route('notifications.index', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('Notifications/Index')
            ->where('notifications.current_page', 2)
            ->where('notifications.last_page', fn ($v) => $v >= 2)
            ->has('notifications.data')
        );
});

// ── 7. Showcase moderation — pending comments (page size 20) ─────────────

it('showcase moderation returns page 2 when more than 20 pending comments exist', function () {
    $staff = User::factory()->create();
    $staff->assignRole('kaprodi');

    $block   = PblBlock::factory()->create();
    $staff->forceFill(['study_program_id' => $block->study_program_id])->save();
    $project = Project::factory()->create(['pbl_block_id' => $block->id]);

    ProjectComment::factory()->count(25)->create([
        'project_id' => $project->id,
        // factory default: status = 'pending'
    ]);

    $this->actingAs($staff)
        ->get(route('showcase.moderation', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('Showcase/Moderation')
            ->where('comments.current_page', 2)
            ->where('comments.last_page', fn ($v) => $v >= 2)
            ->has('comments.data')
        );
});

// ── 8. Audit log index (page size 50) ─────────────────────────────────────

it('audit log returns page 2 when more than 50 activity records exist', function () {
    Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole('admin');

    $block = PblBlock::factory()->create();

    for ($i = 0; $i < 55; $i++) {
        activity()
            ->causedBy($user)
            ->performedOn($block)
            ->log('Test activity #' . ($i + 1));
    }

    $this->actingAs($user)
        ->get(route('audit-log.index', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('AuditLog/Index')
            ->where('logs.current_page', 2)
            ->where('logs.last_page', fn ($v) => $v >= 2)
            ->has('logs.data')
        );
});

// ── 9. Public showcase browse (page size 12, no auth) ─────────────────────

it('public showcase browse returns page 2 when more than 12 public projects exist', function () {
    $block = PblBlock::factory()->create();

    for ($i = 0; $i < 15; $i++) {
        $project = Project::factory()->create([
            'pbl_block_id' => $block->id,
            'status'       => ProjectStatus::Completed,
            'visibility'   => ProjectVisibility::Public,
        ]);
        ProjectShowcase::factory()->create([
            'project_id'   => $project->id,
            'published_at' => now()->subDays($i + 1),
        ]);
    }

    $this->get(route('showcase.browse', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('Public/Showcase/Browse')
            ->where('projects.current_page', 2)
            ->where('projects.last_page', fn ($v) => $v >= 2)
            ->has('projects.data')
        );
});
