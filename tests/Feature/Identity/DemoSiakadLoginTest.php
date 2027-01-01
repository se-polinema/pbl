<?php

/* The one-click account chooser of the simulated SIAKAD (local and testing only). */

use App\Enums\DemoCondition;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\Demo\DemoWorld;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('deliverables');
    Http::preventStrayRequests();
    config(['services.siakad.driver' => 'demo', 'services.siakad.enabled' => true, 'inertia.ssr.enabled' => false]);
    $this->seed();
});

function demoStudent(DemoCondition $condition): User
{
    return User::withTrashed()->where('nim', DemoWorld::nim($condition->student()))->firstOrFail();
}

function assertNoChooser($test): void
{
    $test->post(route('login.siakad.demo'), ['nim' => DemoWorld::nim(1)])->assertNotFound();
    $test->assertGuest();

    $response = $test->get(route('login.siakad'));
    expect($response->getContent())->not->toContain('demoStudents')->not->toContain(DemoWorld::nim(1));
}

it('lists the demo students with class and condition labels', function () {
    $this->get(route('login.siakad'))->assertOk()->assertInertia(function ($page) {
        $students = collect($page->toArray()['props']['demoStudents'])->keyBy('nim');

        expect($students)->toHaveCount(User::withTrashed()->role('student')->count())
            ->and($students[DemoWorld::nim(1)]['classes'])->toBe(['TI-3A'])
            ->and($students[DemoWorld::nim(1)]['conditions'])->toContain(DemoCondition::TeamLeader->label())
            ->and($students[DemoWorld::nim(DemoCondition::Deactivated->student())]['conditions'])->toContain(DemoCondition::Deactivated->label())
            ->and($students->pluck('nim')->reject(fn ($nim) => str_starts_with($nim, '99'))->all())->toBe([]);

        $page->component('Auth/SiakadLogin');
    });
});

it('signs a demo student in with one click', function () {
    $this->post(route('login.siakad.demo'), ['nim' => DemoWorld::nim(1)])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs(demoStudent(DemoCondition::TeamLeader));
});

it('fills in the name of a nameless account at first sign-in', function (string $route) {
    $student = demoStudent(DemoCondition::NameEmpty);
    expect($student->name)->toBe('');

    $this->post(route($route), ['nim' => $student->nim, 'password' => config('demo.password')])
        ->assertRedirect(route('dashboard'));

    expect($student->refresh()->name)->not->toBe('');
})->with(['login.siakad.demo', 'login.siakad.post']);

it('refuses a deactivated student', function (string $route) {
    $this->from(route('login.siakad'))
        ->post(route($route), ['nim' => demoStudent(DemoCondition::Deactivated)->nim, 'password' => config('demo.password')])
        ->assertRedirect(route('login.siakad'))
        ->assertSessionHasErrors('nim');

    $this->assertGuest();
})->with(['login.siakad.demo', 'login.siakad.post']);

it('signs in nobody but demo students', function () {
    $real  = User::factory()->create(['nim' => '2341760001', 'email' => 'real@student.polinema.ac.id']);
    $alike = User::factory()->create(['nim' => '9911111111', 'email' => 'alike@student.polinema.ac.id']);
    $real->assignRole('student');
    $alike->assignRole('student');
    $staff = User::where('email', DemoWorld::email('admin'))->firstOrFail();
    $staff->forceFill(['nim' => '9922222222'])->saveQuietly();

    foreach ([$real->nim, $alike->nim, $staff->nim, '9900009999'] as $nim) {
        $this->post(route('login.siakad.demo'), ['nim' => $nim])->assertNotFound();
        $this->assertGuest();
    }

    expect($this->get(route('login.siakad'))->getContent())
        ->not->toContain($real->nim)->not->toContain($alike->nim)->not->toContain($staff->nim);
});

it('has no chooser with the demo driver off', function () {
    config(['services.siakad.driver' => 'http']);

    assertNoChooser($this);
    $this->get(route('login.siakad'))->assertOk();
});

it('has no chooser outside local and testing', function () {
    $this->app['env'] = 'production';
    // The environment also switches CSRF checking back on.
    $this->withoutMiddleware(Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class);

    assertNoChooser($this);
});

it('has no chooser while SIAKAD sign-in is switched off', function () {
    Setting::set('siakad_login_enabled', '0');

    assertNoChooser($this);
});
