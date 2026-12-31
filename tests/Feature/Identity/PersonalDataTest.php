<?php

/* PRD-03 SEC-14 to SEC-20: personal data leaves the server only where a role needs it. */

use App\Enums\ProjectStatus;
use App\Enums\ProjectVisibility;
use App\Models\Project;
use App\Models\ProjectShowcase;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Support\Facades\Route;
use Tighten\Ziggy\BladeRouteGenerator;

require_once __DIR__.'/../Authorization/world.php';

beforeEach(function () {
    $this->seed(ReferenceSeeder::class);
    config(['inertia.ssr.enabled' => false]);
});

function inertiaProps($response): array
{
    return $response->assertOk()->viewData('page')['props'];
}

/** @return list<string> */
function allKeys(mixed $value): array
{
    if (! is_array($value)) {
        return [];
    }

    return collect($value)->flatMap(fn ($child, $key) => [(string) $key, ...allKeys($child)])->unique()->values()->all();
}

it('hides personal fields when a user is serialized', function () {
    $user = User::factory()->create(['nim' => '2341760001', 'nip' => '1', 'phone' => '0812', 'google_id' => 'g', 'auth_provider' => 'google']);

    expect(array_keys($user->fresh()->toArray()))
        ->not->toContain('email', 'nim', 'nip', 'phone', 'google_id', 'auth_provider', 'email_verified_at', 'password', 'remember_token');
});

it('shows only public fields of team members on the public showcase', function () {
    $member = User::factory()->create(['nim' => '2341760001', 'phone' => '0812000111', 'google_id' => 'g-secret']);
    $project = Project::factory()->create(['visibility' => ProjectVisibility::Public, 'status' => ProjectStatus::Active, 'slug' => 'demo-project']);
    ProjectShowcase::factory()->create(['project_id' => $project->id, 'published_at' => now()]);
    $team = Team::factory()->create(['project_id' => $project->id, 'pbl_block_id' => $project->pbl_block_id]);
    $team->members()->create(['user_id' => $member->id, 'role' => 'leader', 'joined_at' => now()]);

    $props = inertiaProps($this->get(route('showcase.show', 'demo-project')));

    expect(array_keys($props['project']['teams'][0]['users'][0]))->toBe(['id', 'name', 'avatar'])
        ->and(allKeys($props))->not->toContain('email', 'nim', 'nip', 'phone', 'google_id')
        ->and(json_encode($props))->not->toContain($member->email, '2341760001', '0812000111', 'g-secret');
});

it('shares exactly the whitelisted keys of the signed-in user', function () {
    $user = User::factory()->create(['nim' => '2341760001', 'phone' => '0812']);
    $user->assignRole('student');

    expect(array_keys(inertiaProps($this->actingAs($user)->get(route('dashboard')))['auth']['user']))
        ->toBe(['id', 'name', 'email', 'avatar', 'locale']);
});

it('sends staff identifiers to staff and teammates but not to other students', function () {
    $w = authWorld();
    $w->student->update(['nim' => '2341760001']);
    $w->mate->update(['nim' => '2341760002']);
    $w->lecturer->update(['nip' => '198000000001']);

    $mateSees = collect(inertiaProps($this->actingAs($w->mate)->get(route('teams.show', $w->team)))['members'])->pluck('user')->keyBy('id');
    expect($mateSees[$w->student->id]['nim'])->toBe('2341760001')
        ->and($mateSees[$w->student->id])->not->toHaveKeys(['email', 'phone']);

    $lecturerSees = inertiaProps($this->actingAs($w->lecturer)->get(route('blocks.show', $w->block)));
    expect(collect($lecturerSees['block']['enrollments'])->pluck('user.nim'))->toContain('2341760001');

    $studentSees = inertiaProps($this->actingAs($w->otherStudent)->get(route('blocks.show', $w->block)));
    expect(json_encode($studentSees))->not->toContain('198000000001', '2341760001')
        ->and(allKeys($studentSees))->not->toContain('nim', 'nip', 'phone');
});

it('gives the lecturer list of the block form its identifiers', function () {
    $w = authWorld();
    $w->lecturer->update(['nip' => '198000000001']);

    $props = inertiaProps($this->actingAs($w->admin)->get(route('blocks.create')));

    expect(collect($props['lecturers'])->pluck('nip'))->toContain('198000000001')
        ->and(allKeys($props['lecturers']))->not->toContain('email', 'phone');
});

/** @return list<string> route names the page hands to the browser */
function ziggyNames($test, ?User $user, string $url): array
{
    BladeRouteGenerator::$generated = false;
    $response = ($user ? $test->actingAs($user) : $test)->get($url)->assertOk();

    preg_match('/const Ziggy=(\{.*?\});/s', $response->getContent(), $match);
    $fromBlade = array_keys(json_decode($match[1], true)['routes']);
    $fromProps = array_keys($response->viewData('page')['props']['ziggy']['routes']);

    expect($fromBlade)->toEqualCanonicalizing($fromProps);

    return $fromProps;
}

it('sends a guest only public and authentication routes', function () {
    $names = ziggyNames($this, null, route('login'));

    expect($names)->toContain('login', 'showcase.home', 'auth.google')
        ->and(collect($names)->filter(fn ($name) => preg_match('/^(admin\.|audit-log\.|students\.|reports\.|teams\.|blocks\.)/', $name))->all())->toBe([]);
});

it('sends each role group its own routes', function (string $role, array $has, array $lacks) {
    $user = User::factory()->create();
    $user->assignRole($role);

    $names = ziggyNames($this, $user, route('dashboard'));

    expect($names)->toContain(...$has)->not->toContain(...$lacks);
})->with([
    ['student', ['teams.index', 'logout'], ['students.import', 'blocks.create', 'audit-log.index', 'admin.settings']],
    ['lecturer', ['teams.index', 'students.import'], ['audit-log.index', 'admin.settings']],
    ['admin', ['students.import', 'audit-log.index', 'admin.settings', 'admin.staff.index'], ['register']],
]);

it('lists every route that needs a sign-in in the group matching its middleware', function () {
    $groups = config('ziggy.groups');

    foreach (Route::getRoutes()->getRoutesByName() as $name => $route) {
        $middleware = $route->gatherMiddleware();
        // Package routes are in no group and so are never sent.
        if (! in_array('web', $middleware, true) || str_starts_with($name, 'sanctum.')) {
            continue;
        }

        $expected = match (true) {
            ! in_array('auth', $middleware, true) => 'public',
            in_array('role:admin', $middleware, true) => 'admin',
            collect($middleware)->contains(fn ($m) => str_starts_with($m, 'role:')) => 'staff',
            default => 'app',
        };
        $listed = array_keys(array_filter($groups, fn ($patterns) => Illuminate\Support\Str::is($patterns, $name)));

        expect($listed)->toBe([$expected], $name);
    }
});

it('gives the audit log no personal fields of actors or subjects', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin);
    User::factory()->create(['nim' => '2341760001', 'phone' => '0812']);

    $props = inertiaProps($this->get(route('audit-log.index')));

    expect(collect($props['logs']['data'])->pluck('subject')->filter()->flatMap(fn ($s) => array_keys($s)))->not->toContain('phone', 'google_id', 'created_at');
});
