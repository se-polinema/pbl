<?php

/* Roster management, section 3: leaving during a block takes the student out of the counts and keeps their work (PRD-17). */

use App\Enums\BlockStatus;
use App\Enums\LogbookStatus;
use App\Enums\StudentStatus;
use App\Enums\TeamRole;
use App\Models;
use App\Services\ContributionService;
use App\Services\OversightStats;
use App\Services\PblBlockService;
use App\Services\ReviewQueue;

require_once __DIR__.'/../Authorization/world.php';

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
    $this->w = authWorld();
    $this->w->term->update(['start_date' => now()->subWeeks(3)->toDateString()]);
    $this->w->team->update(['class_group_id' => $this->w->classGroup->id]);
    // The world enrolls directly; the class list is what an enrollment would have made.
    (require database_path('migrations/2027_01_01_000003_create_class_roster_tables.php'))->fillFromEnrollments();
});

function setStatusOf($test, Models\User $student, string $status, array $data = [])
{
    app()->forgetScopedInstances();

    return $test->actingAs($test->w->coordinator)
        ->put(route('classes.students.status', [$test->w->classGroup, $student]), ['status' => $status] + $data);
}

function teamStats($test): array
{
    app()->forgetScopedInstances();
    $tree = app(OversightStats::class)->forUser($test->w->coordinator, $test->w->term->id)['tree'];
    $teams = collect($tree[0]['children'][0]['children'])->flatMap(fn ($level) => $level['children'])
        ->flatMap(fn ($class) => $class['children'])->flatMap(fn ($block) => $block['children']);

    return $teams->firstWhere('id', $test->w->team->id);
}

it('takes the student out of their team and block and keeps their work', function (StudentStatus $status) {
    setStatusOf($this, $this->w->student, $status->value)->assertSessionHasNoErrors();

    expect($this->w->team->members()->pluck('user_id')->all())->toBe([$this->w->mate->id])
        ->and($this->w->team->members()->value('role'))->toBe(TeamRole::Leader)
        ->and(Models\Enrollment::where('user_id', $this->w->student->id)->exists())->toBeFalse()
        ->and(Models\Logbook::where('user_id', $this->w->student->id)->count())->toBe(3)
        ->and(Models\FormerTeamMember::where('user_id', $this->w->student->id)->value('team_id'))->toBe($this->w->team->id);
})->with([StudentStatus::OnLeave, StudentStatus::Left]);

it('drops them from the overview figures and the review queue', function () {
    app()->forgetScopedInstances();
    $queue = app(ReviewQueue::class)->counts($this->w->lecturer)['logbooks'];
    $before = teamStats($this);

    setStatusOf($this, $this->w->student, 'on_leave');
    $after = teamStats($this);

    app()->forgetScopedInstances();
    expect($before['behind'])->toContain('student')
        ->and($before['stats']['weeksWithoutReview'])->toBe(1)
        ->and($after['behind'])->not->toContain('student')
        ->and($after['stats']['weeksWithoutReview'])->toBe(0)
        ->and($after['stats']['students'])->toBe(1)
        ->and(app(ReviewQueue::class)->counts($this->w->lecturer)['logbooks'])->toBe($queue - 1);
});

it('lets the coordinator name the new leader', function () {
    $third = tap(Models\User::factory()->create())->assignRole('student');
    Models\TeamMember::create(['team_id' => $this->w->team->id, 'user_id' => $third->id, 'role' => TeamRole::Member, 'joined_at' => now()->addHour()]);

    setStatusOf($this, $this->w->student, 'on_leave', ['leaders' => [$this->w->team->id => $third->id]])->assertSessionHasNoErrors();

    expect($this->w->team->members()->where('role', TeamRole::Leader)->sole()->user_id)->toBe($third->id);
});

it('empties a team whose only member leaves, and the next to join leads it', function () {
    $this->w->otherTeam->update(['class_group_id' => $this->w->classGroup->id]);
    setStatusOf($this, $this->w->otherStudent, 'left')->assertSessionHasNoErrors();

    expect($this->w->otherTeam->members()->count())->toBe(0);

    app()->forgetScopedInstances();
    $this->actingAs($this->w->freeStudent)->post(route('teams.join', $this->w->otherTeam))->assertSessionHasNoErrors();

    expect($this->w->otherTeam->members()->sole()->role)->toBe(TeamRole::Leader);
});

it('recomputes the contribution of those who stay', function () {
    app(ContributionService::class)->recompute($this->w->team);

    setStatusOf($this, $this->w->student, 'on_leave');

    app()->forgetScopedInstances();
    $props = json_decode(json_encode($this->actingAs($this->w->lecturer)
        ->get(route('contributions.show', $this->w->team))->assertOk()->viewData('page')['props']), true);

    expect(array_column($props['contributions'], 'user_id'))->toBe([$this->w->mate->id]);
});

it('leaves finished blocks alone', function () {
    $this->w->block->update(['status' => BlockStatus::Completed]);

    setStatusOf($this, $this->w->student, 'on_leave');

    expect($this->w->team->members()->count())->toBe(2)
        ->and(Models\Enrollment::where('user_id', $this->w->student->id)->exists())->toBeTrue();
});

it('keeps them out of blocks and teams until they are active again', function () {
    setStatusOf($this, $this->w->student, 'on_leave');
    $blocks = app(PblBlockService::class);

    expect($blocks->enrollStudents($this->w->block, [$this->w->student->id], $this->w->classGroup))->toHaveCount(1)
        ->and($blocks->enrollCandidates($this->w->block)->pluck('id')->all())->not->toContain($this->w->student->id);

    app()->forgetScopedInstances();
    $this->actingAs($this->w->student)->post(route('teams.join', $this->w->otherTeam))->assertForbidden();

    setStatusOf($this, $this->w->student, 'active')->assertSessionHasNoErrors();

    // Back, they are enrolled and placed again; their earlier entries count once more.
    expect($blocks->enrollStudents($this->w->block, [$this->w->student->id], $this->w->classGroup))->toBe([]);
    app()->forgetScopedInstances();
    $queue = app(ReviewQueue::class)->counts($this->w->lecturer)['logbooks'];
    Models\TeamMember::create(['team_id' => $this->w->team->id, 'user_id' => $this->w->student->id, 'role' => TeamRole::Member, 'joined_at' => now()]);
    app()->forgetScopedInstances();

    expect(app(ReviewQueue::class)->counts($this->w->lecturer)['logbooks'])->toBe($queue + 1);
});

it('lets the student read their own history', function () {
    setStatusOf($this, $this->w->student, 'on_leave', ['note' => 'Cuti']);
    Models\Logbook::factory()->create([
        'team_id' => $this->w->team->id, 'user_id' => $this->w->mate->id, 'milestone_id' => $this->w->milestone->id,
        'status' => LogbookStatus::Verified, 'week_start' => '2025-10-06',
    ])->activities()->create(['activity_date' => '2025-10-06', 'description' => 'Not theirs', 'hours' => 1]);

    app()->forgetScopedInstances();
    $props = json_decode(json_encode($this->actingAs($this->w->student)->get(route('my.history'))->assertOk()->viewData('page')['props']), true);
    $term = $props['terms'][0];

    expect($term['status'])->toBe('on_leave')
        ->and($term['teams'][0]['name'])->toBe('Team T')
        ->and($term['teams'][0]['teammates'])->toBe(['mate'])
        ->and($term['teams'][0]['logbooks'])->toHaveCount(3)
        ->and($term['teams'][0]['tasks'])->toBeArray()
        ->and(json_encode($props))->not->toContain('Not theirs');
});

it('saves a task that is still assigned to someone who left', function () {
    $this->w->task->update(['assigned_to_id' => $this->w->student->id]);
    setStatusOf($this, $this->w->student, 'left');

    app(App\Services\TaskService::class)->update($this->w->task->fresh(), ['assigned_to_id' => $this->w->student->id, 'title' => 'Renamed']);

    expect($this->w->task->fresh()->title)->toBe('Renamed');
});
