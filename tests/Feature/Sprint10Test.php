<?php

use App\Enums\ObeReportStatus;
use App\Models\BlockLecturer;
use App\Models\Course;
use App\Models\ObeReport;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    foreach (['student', 'lecturer', 'program_coordinator', 'kaprodi', 'kajur'] as $r) {
        Role::firstOrCreate(['name' => $r, 'guard_name' => 'web']);
    }
});

function makeReportBlock(): array
{
    $dept     = \App\Models\Department::factory()->create();
    $program  = \App\Models\StudyProgram::factory()->create(['department_id' => $dept->id]);
    $term     = \App\Models\AcademicTerm::factory()->create();
    $template = \App\Models\ScheduleTemplate::factory()->create(['total_weeks' => 16]);
    $block    = \App\Models\PblBlock::factory()->create([
        'name'                 => 'Test Block Laporan',
        'study_program_id'     => $program->id,
        'academic_term_id'     => $term->id,
        'schedule_template_id' => $template->id,
    ]);

    $lecturer = User::factory()->create();
    $lecturer->assignRole('lecturer');
    BlockLecturer::create(['pbl_block_id' => $block->id, 'user_id' => $lecturer->id, 'course_id' => Course::factory()->create()->id]);

    return compact('block', 'lecturer', 'program', 'term');
}

function inertiaHeaders10(): array
{
    $manifest = public_path('build/manifest.json');
    $version  = file_exists($manifest) ? hash_file('xxh128', $manifest) : '';
    return ['X-Inertia' => 'true', 'X-Inertia-Version' => $version];
}

function insertNotification(User $user, bool $unread = true): string
{
    $id = (string) Str::uuid();
    DB::table('notifications')->insert([
        'id'              => $id,
        'type'            => 'App\\Notifications\\TestNotif',
        'notifiable_type' => 'user',
        'notifiable_id'   => $user->id,
        'data'            => json_encode(['message' => 'hello']),
        'read_at'         => $unread ? null : now(),
        'created_at'      => now(),
        'updated_at'      => now(),
    ]);
    return $id;
}

// ── Report index ──────────────────────────────────────────────────────────────

test('report index returns inertia page', function () {
    ['block' => $block, 'lecturer' => $lecturer] = makeReportBlock();

    $this->actingAs($lecturer)->withHeaders(inertiaHeaders10())
        ->get(route('reports.index', $block->id))
        ->assertOk()
        ->assertJson(['component' => 'Reports/Index'])
        ->assertJsonStructure(['props' => ['block', 'teams']]);
});

test('unauthenticated user cannot access report index', function () {
    ['block' => $block] = makeReportBlock();

    $this->get(route('reports.index', $block->id))
        ->assertRedirect(route('login'));
});

// ── Grade Excel ───────────────────────────────────────────────────────────────

test('grades excel download returns spreadsheet', function () {
    Excel::fake();
    ['block' => $block, 'lecturer' => $lecturer] = makeReportBlock();

    $this->actingAs($lecturer)
        ->get(route('reports.grades', $block->id))
        ->assertOk();

    Excel::assertDownloaded('grades-test-block-laporan.xlsx');
});

// ── Logbook Excel ─────────────────────────────────────────────────────────────

test('logbook excel download returns spreadsheet', function () {
    Excel::fake();
    ['block' => $block, 'lecturer' => $lecturer] = makeReportBlock();

    $team = Team::factory()->create([
        'pbl_block_id' => $block->id,
        'name'         => 'Tim Alpha',
    ]);

    $this->actingAs($lecturer)
        ->get(route('reports.logbook', $team->id))
        ->assertOk();

    Excel::assertDownloaded('logbook-tim-alpha.xlsx');
});

// ── OBE PDF ───────────────────────────────────────────────────────────────────

test('obe pdf returns 404 when no report exists', function () {
    ['block' => $block, 'lecturer' => $lecturer] = makeReportBlock();

    $this->actingAs($lecturer)
        ->get(route('reports.obe-pdf', $block->id))
        ->assertNotFound();
});

test('obe pdf download returns pdf content-type when report exists', function () {
    ['block' => $block, 'lecturer' => $lecturer, 'program' => $program, 'term' => $term] = makeReportBlock();

    $block->update([
        'study_program_id' => $program->id,
        'academic_term_id' => $term->id,
    ]);

    ObeReport::factory()->create([
        'pbl_block_id'    => $block->id,
        'generated_by_id' => $lecturer->id,
        'cpmk_summary'    => [],
        'cpl_summary'     => [],
        'eval_summary'    => ['block_avg' => 0, 'block_count' => 0, 'lecturer_evals' => []],
        'status'          => ObeReportStatus::Draft,
    ]);

    $response = $this->actingAs($lecturer)
        ->get(route('reports.obe-pdf', $block->id));

    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toContain('application/pdf');
});

// ── Audit Log ─────────────────────────────────────────────────────────────────

test('audit log index returns inertia page', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('admin', 'web'));

    $this->actingAs($admin)->withHeaders(inertiaHeaders10())
        ->get(route('audit-log.index'))
        ->assertOk()
        ->assertJson(['component' => 'AuditLog/Index'])
        ->assertJsonStructure(['props' => ['logs', 'filters']]);
});

test('audit log filters by subject_type returns results', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('admin', 'web'));

    activity()->causedBy($admin)->performedOn($admin)->log('test event');

    $response = $this->actingAs($admin)->withHeaders(inertiaHeaders10())
        ->get(route('audit-log.index', ['subject_type' => 'User']))
        ->assertOk()
        ->assertJson(['component' => 'AuditLog/Index']);

    $total = $response->json('props.logs.total');
    expect($total)->toBeGreaterThanOrEqual(1);
});

test('audit log date range filter returns zero for future dates', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('admin', 'web'));

    $response = $this->actingAs($admin)->withHeaders(inertiaHeaders10())
        ->get(route('audit-log.index', ['date_from' => '2099-01-01', 'date_to' => '2099-12-31']))
        ->assertOk()
        ->assertJson(['component' => 'AuditLog/Index']);

    expect($response->json('props.logs.total'))->toBe(0);
});

// ── Notifications ─────────────────────────────────────────────────────────────

test('notifications index returns paginated list with unread_count', function () {
    $user = User::factory()->create();
    $user->assignRole('student');

    insertNotification($user);

    $response = $this->actingAs($user)->withHeaders(inertiaHeaders10())
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertJson(['component' => 'Notifications/Index']);

    expect($response->json('props.unread_count'))->toBe(1);
});

test('mark notification as read updates read_at', function () {
    $user = User::factory()->create();
    $user->assignRole('student');

    $id = insertNotification($user);

    $this->actingAs($user)
        ->post(route('notifications.read', $id))
        ->assertRedirect();

    expect(DB::table('notifications')->where('id', $id)->first()->read_at)->not->toBeNull();
});

test('mark all notifications as read clears all unread', function () {
    $user = User::factory()->create();
    $user->assignRole('student');

    foreach (range(1, 3) as $_) {
        insertNotification($user);
    }

    $this->actingAs($user)
        ->post(route('notifications.read-all'))
        ->assertRedirect();

    $unread = DB::table('notifications')
        ->where('notifiable_id', $user->id)
        ->whereNull('read_at')
        ->count();

    expect($unread)->toBe(0);
});
