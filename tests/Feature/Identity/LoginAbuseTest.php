<?php

/* PRD-03 SEC-21 to SEC-25: throttling, logging and tooling. */

use App\Contracts\SiakadClient;
use App\Enums\ProjectVisibility;
use App\Models\Project;
use App\Models\ProjectShowcase;
use App\Models\Setting;
use App\Models\User;
use App\Services\Siakad\FakeSiakadClient;
use App\Services\Siakad\HttpSiakadClient;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Log\Events\MessageLogged;

beforeEach(function () {
    $this->seed(ReferenceSeeder::class);
    Setting::set('siakad_login_enabled', '1');
});

function siakadAttempt($test, string $nim, string $ip, string $password = 'wrong')
{
    return $test->withServerVariables(['REMOTE_ADDR' => $ip])
        ->post(route('login.siakad.post'), ['nim' => $nim, 'password' => $password]);
}

it('throttles SIAKAD attempts per NIM and address without locking the NIM out elsewhere', function () {
    $fake = (new FakeSiakadClient)->seed('2341760001', 'right');
    $this->app->instance(SiakadClient::class, $fake);
    $student = User::factory()->create(['nim' => '2341760001']);
    $student->assignRole('student');

    foreach (range(1, 5) as $attempt) {
        siakadAttempt($this, '2341760001', '10.0.0.1');
    }

    siakadAttempt($this, '2341760001', '10.0.0.1', 'right')->assertSessionHasErrors('nim');
    expect(session('errors')->first('nim'))->toContain('Too many');
    $this->assertGuest();

    siakadAttempt($this, '2341760001', '10.0.0.2', 'right')->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($student);
});

it('throttles password spraying across NIMs from one address', function () {
    $this->app->instance(SiakadClient::class, new FakeSiakadClient);

    foreach (range(1, 20) as $number) {
        siakadAttempt($this, "23417600{$number}", '10.0.0.3');
    }

    siakadAttempt($this, '2341769999', '10.0.0.3')->assertSessionHasErrors('nim');
    expect(session('errors')->first('nim'))->toContain('Too many');
});

it('signs only students in through SIAKAD', function () {
    $this->app->instance(SiakadClient::class, (new FakeSiakadClient)->seed('2341760001', 'right'));
    $lecturer = User::factory()->create(['nim' => '2341760001']);
    $lecturer->assignRole('lecturer');

    siakadAttempt($this, '2341760001', '10.0.0.4', 'right')->assertSessionHasErrors('nim');

    $this->assertGuest();
});

it('returns 429 for the 61st clap of one address within a minute', function () {
    $projects = Project::factory()->count(2)->create(['visibility' => ProjectVisibility::Public]);
    $projects->each(fn ($project) => ProjectShowcase::factory()->create(['project_id' => $project->id]));

    foreach (range(1, 60) as $clap) {
        $this->postJson(route('showcase.clap', $projects[$clap % 2]))->assertOk();
    }

    $this->postJson(route('showcase.clap', $projects[0]))->assertTooManyRequests();
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->postJson(route('showcase.clap', $projects[0]))->assertOk();
});

it('puts a named limiter on every login and showcase write route', function () {
    $expected = [
        'auth.google' => 'oauth', 'auth.google.callback' => 'oauth', 'login.siakad.post' => 'siakad-login',
        'showcase.clap' => 'showcase-clap', 'showcase.comments.store' => 'showcase-comment',
    ];

    foreach ($expected as $name => $limiter) {
        expect(Route::getRoutes()->getByName($name)->gatherMiddleware())->toContain("throttle:{$limiter}");
    }
});

it('rejects an anonymous comment', function () {
    $project = Project::factory()->create(['visibility' => ProjectVisibility::Public]);

    $this->post(route('showcase.comments.store', $project), ['body' => 'hi'])->assertRedirect(route('login'));
});

it('logs neither the SKKM response body nor the NIM or password', function (int $status, mixed $body) {
    config(['services.siakad.login_url' => 'https://skkm.invalid/login']);
    Http::fake(['skkm.invalid/*' => Http::response($body, $status)]);
    $logged = [];
    Event::listen(MessageLogged::class, function ($event) use (&$logged) {
        $logged[] = $event->message.json_encode($event->context);
    });

    (new HttpSiakadClient)->verify('2341760001', 'the-password');

    expect($logged)->not->toBeEmpty()
        ->and(implode($logged))->not->toContain('PRIVATE-BODY', '2341760001', 'the-password')
        ->toContain((string) $status, hash_hmac('sha256', '2341760001', config('app.key')));
})->with([
    [200, ['success' => true, 'data' => ['mhsnama' => 'PRIVATE-BODY']]],
    [200, ['success' => false, 'message' => 'PRIVATE-BODY']],
    [500, 'PRIVATE-BODY'],
]);

it('logs only the exception class when SKKM is unreachable', function () {
    Http::fake(fn () => throw new Illuminate\Http\Client\ConnectionException('PRIVATE-BODY https://skkm.invalid?u=2341760001'));
    $logged = [];
    Event::listen(MessageLogged::class, function ($event) use (&$logged) {
        $logged[] = $event->message.json_encode($event->context);
    });

    (new HttpSiakadClient)->verify('2341760001', 'the-password');

    expect(implode($logged))->not->toContain('PRIVATE-BODY', '2341760001');
});

it('runs siakad:test in the local environment only', function (string $environment) {
    Http::fake();
    app()->detectEnvironment(fn () => $environment);

    $this->artisan('siakad:test', ['username' => '2341760001'])->assertFailed();

    Http::assertNothingSent();
})->with(['production', 'testing', 'staging']);

it('has no endpoint override on siakad:test', function () {
    expect(Artisan::all()['siakad:test']->getDefinition()->hasOption('endpoint'))->toBeFalse();
});

it('never uses the demo SIAKAD driver outside local and testing', function () {
    config(['services.siakad.driver' => 'demo']);
    $student = User::factory()->create(['nim' => '9900000001']);
    app()->detectEnvironment(fn () => 'production');

    expect(app(SiakadClient::class))->toBeInstanceOf(HttpSiakadClient::class)
        ->and((new App\Services\Siakad\DemoSiakadClient)->verify('9900000001', 'password'))->toBeNull();
});

it('reloads the whole page after signing in and out, so the route list is renewed', function () {
    $partner = User::factory()->create();
    $partner->assignRole('industry_partner');
    $version = app(App\Http\Middleware\HandleInertiaRequests::class)->version(request()) ?? '';
    $headers = ['X-Inertia' => 'true', 'X-Inertia-Version' => $version];

    $this->withHeaders($headers)->post('/login', ['email' => $partner->email, 'password' => 'password'])
        ->assertStatus(409)->assertHeader('X-Inertia-Location', route('dashboard'));
    $this->assertAuthenticatedAs($partner);

    $this->withHeaders($headers)->post('/logout')->assertStatus(409)->assertHeader('X-Inertia-Location', url('/'));
});
