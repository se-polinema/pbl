<?php

/* PRD-03 SEC-1 to SEC-10: no path lets one person into another person's account. */

use App\Models\User;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;

beforeEach(fn () => $this->seed(ReferenceSeeder::class));

function account(string $role, array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    $user->assignRole($role);

    return $user;
}

/** A staff account as an admin pre-creates it: no password, not yet linked. */
function preCreated(string $role = 'lecturer', array $attributes = []): User
{
    return account($role, $attributes + ['email' => 'dosen@polinema.ac.id', 'password' => null, 'email_verified_at' => null]);
}

function fakeGoogle(array $claims = []): void
{
    $claims += ['sub' => 'google-1', 'email' => 'dosen@polinema.ac.id', 'email_verified' => true, 'hd' => 'polinema.ac.id'];

    $google = (new GoogleUser)->setRaw($claims)->map([
        'id' => $claims['sub'], 'email' => $claims['email'], 'name' => 'Google Name', 'avatar' => 'https://example.com/a.png',
    ]);

    Socialite::shouldReceive('driver->user')->andReturn($google);
}

it('has no self-registration', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', ['name' => 'X', 'email' => 'dosen@polinema.ac.id', 'password' => 'secret-password-1', 'password_confirmation' => 'secret-password-1'])
        ->assertNotFound();

    expect(User::count())->toBe(0);
});

it('does not link a Google sign-in to an unverified row that has a password', function () {
    $squatter = account('lecturer', ['email' => 'dosen@polinema.ac.id', 'email_verified_at' => null]);
    $before = $squatter->fresh()->getAttributes();
    fakeGoogle();

    $this->get(route('auth.google.callback'))->assertRedirect(route('login'))->assertSessionHasErrors('google');

    $this->assertGuest();
    expect($squatter->fresh()->getAttributes())->toBe($before);
});

it('links a pre-created staff row and signs in without remembering', function () {
    $lecturer = preCreated();
    fakeGoogle();

    $response = $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($lecturer);
    expect($lecturer->fresh()->google_id)->toBe('google-1')
        ->and($lecturer->fresh()->email_verified_at)->not->toBeNull()
        ->and(collect($response->headers->getCookies())->filter(fn ($c) => str_starts_with($c->getName(), 'remember_')))->toBeEmpty();
});

it('sets the remember cookie only when the user asked for it', function () {
    preCreated();
    fakeGoogle();

    $response = $this->withSession(['auth.google.remember' => true])->get(route('auth.google.callback'));

    expect(collect($response->headers->getCookies())->filter(fn ($c) => str_starts_with($c->getName(), 'remember_')))->not->toBeEmpty();
});

it('finds a linked account by google_id before looking at the email', function () {
    $linked = preCreated('lecturer', ['email' => 'old@polinema.ac.id']);
    $linked->forceFill(['google_id' => 'google-1'])->save();
    $other = preCreated();
    fakeGoogle();

    $this->get(route('auth.google.callback'));

    $this->assertAuthenticatedAs($linked);
    expect($other->fresh()->google_id)->toBeNull();
});

it('refuses a Google sign-in', function (array $claims, Closure $existing) {
    $existing();
    $count = User::withTrashed()->count();
    $rows = User::withTrashed()->get()->map->getAttributes()->all();
    fakeGoogle($claims);

    $this->get(route('auth.google.callback'))->assertRedirect(route('login'))->assertSessionHasErrors('google');

    $this->assertGuest();
    expect(User::withTrashed()->count())->toBe($count)
        ->and(User::withTrashed()->get()->map->getAttributes()->all())->toBe($rows);
})->with([
    'no pre-created row' => [[], fn () => fn () => null],
    'no hd claim' => [['hd' => null], fn () => fn () => preCreated()],
    'foreign hd claim' => [['hd' => 'example.com'], fn () => fn () => preCreated()],
    'email not verified' => [['email_verified' => false], fn () => fn () => preCreated()],
    'email outside the staff domain' => [['email' => 'dosen@polinema.ac.id.evil.test'], fn () => fn () => preCreated('lecturer', ['email' => 'dosen@polinema.ac.id.evil.test'])],
    'student domain' => [['email' => 'x@student.polinema.ac.id', 'hd' => 'student.polinema.ac.id'], fn () => fn () => preCreated('lecturer', ['email' => 'x@student.polinema.ac.id'])],
    'student row' => [[], fn () => fn () => preCreated('student')],
    'partner row' => [[], fn () => fn () => preCreated('industry_partner')],
    'row without a role' => [[], fn () => fn () => User::factory()->create(['email' => 'dosen@polinema.ac.id', 'password' => null])],
    'row linked to another Google account' => [[], fn () => fn () => preCreated()->forceFill(['google_id' => 'someone-else'])->save()],
    'deleted row' => [[], fn () => fn () => preCreated()->delete()],
]);

it('keeps signed-in users off the Google routes', function () {
    $user = account('lecturer');

    $this->actingAs($user)->get(route('auth.google'))->assertRedirect();
    expect(app('router')->getRoutes()->getByName('auth.google.callback')->gatherMiddleware())->toContain('guest', 'throttle:oauth')
        ->and(app('router')->getRoutes()->getByName('auth.google')->gatherMiddleware())->toContain('guest', 'throttle:oauth');
});

it('lets only partners and the administrator sign in with a password', function (string $role, bool $allowed) {
    $user = account($role);

    $this->post('/login', ['email' => $user->email, 'password' => 'password']);

    expect(auth()->check())->toBe($allowed);
})->with([
    ['student', false], ['lecturer', false], ['program_coordinator', false], ['kaprodi', false],
    ['kajur', false], ['industry_partner', true], ['admin', true],
]);

it('shows the password form only on the partner and administrator path', function () {
    $this->get(route('login'))->assertInertia(fn ($p) => $p->component('Auth/Login')->where('passwordForm', false));
    $this->get(route('login.partner'))->assertInertia(fn ($p) => $p->component('Auth/Login')->where('passwordForm', true));
});

it('mails password reset links to partners only', function () {
    Notification::fake();
    $partner = account('industry_partner');
    $others = [account('admin'), account('lecturer'), account('student')];

    foreach ([$partner, ...$others] as $user) {
        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasNoErrors()->assertSessionHas('status');
    }
    $this->post(route('password.email'), ['email' => 'nobody@example.com'])->assertSessionHasNoErrors()->assertSessionHas('status');

    Notification::assertSentTo($partner, ResetPassword::class);
    Notification::assertNotSentTo($others, ResetPassword::class);
});

it('does not reset the password of a non-partner even with a valid token', function (string $role) {
    $user = account($role);
    $token = app('auth.password.broker')->createToken($user);

    $this->post(route('password.store'), ['token' => $token, 'email' => $user->email, 'password' => 'another-password-1', 'password_confirmation' => 'another-password-1'])
        ->assertSessionHasErrors('email');

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
})->with(['admin', 'lecturer', 'student']);

it('requires email verification of partners only', function () {
    $partner = account('industry_partner', ['email_verified_at' => null]);
    $student = account('student', ['email_verified_at' => null]);

    $this->actingAs($partner)->get(route('dashboard'))->assertRedirect(route('verification.notice'));
    $this->actingAs($partner)->get(route('teams.index'))->assertRedirect(route('verification.notice'));
    $this->actingAs($student)->get(route('dashboard'))->assertOk();
});

it('refuses a password change or account deletion from a user without password sign-in', function () {
    $lecturer = account('lecturer');

    $this->actingAs($lecturer)->put(route('password.update'), ['current_password' => 'password', 'password' => 'another-password-1', 'password_confirmation' => 'another-password-1'])
        ->assertForbidden();
    $this->actingAs($lecturer)->delete(route('profile.destroy'), ['password' => 'password'])->assertForbidden();
});

it('does not let a Google or SIAKAD account change its email address', function () {
    $student = account('student', ['email' => 'mhs@student.polinema.ac.id']);

    $this->actingAs($student)->patch(route('profile.update'), ['name' => 'X', 'email' => 'dosen@polinema.ac.id'])
        ->assertSessionHasErrors('email');

    expect($student->fresh()->email)->toBe('mhs@student.polinema.ac.id');
});

// ─── Local demo staff ─────────────────────────────────────────────────────────

it('lets seeded demo staff use a password only when a developer switched it on', function () {
    $staff = account('lecturer', ['email' => 'lecturer1@demo.test']);
    $credentials = ['email' => $staff->email, 'password' => 'password'];

    config(['demo.staff_login' => false]);
    $this->post('/login', $credentials);
    $this->assertGuest();

    config(['demo.staff_login' => true]);
    $this->post('/login', $credentials);
    $this->assertAuthenticatedAs($staff);
});

it('never offers the demo staff sign-in outside local and testing', function (string $environment) {
    config(['demo.staff_login' => true]);
    $staff = account('lecturer', ['email' => 'lecturer1@demo.test']);
    app()->detectEnvironment(fn () => $environment);

    $this->withoutMiddleware(ValidateCsrfToken::class)->post('/login', ['email' => $staff->email, 'password' => 'password']);

    $this->assertGuest();
})->with(['production', 'staging']);

it('limits the demo staff sign-in to demo addresses and staff', function () {
    config(['demo.staff_login' => true]);
    $real = account('lecturer', ['email' => 'dosen@polinema.ac.id']);
    $student = account('student', ['email' => 'student1@demo.test']);

    expect($real->maySignInWithPassword())->toBeFalse()
        ->and($student->maySignInWithPassword())->toBeFalse();
});

// ─── Break-glass administrator ────────────────────────────────────────────────

it('creates the break-glass administrator and resets its password by command only', function () {
    $this->artisan('admin:create', ['email' => 'root@example.com'])
        ->expectsQuestion('Password (hidden, at least 12 characters)', 'first-long-password')
        ->expectsQuestion('Repeat the password', 'first-long-password')
        ->assertSuccessful();

    $admin = User::where('email', 'root@example.com')->firstOrFail();
    expect($admin->hasRole('admin'))->toBeTrue()->and($admin->email_verified_at)->not->toBeNull();

    $this->artisan('admin:create', ['email' => 'root@example.com'])
        ->expectsQuestion('Password (hidden, at least 12 characters)', 'second-long-password')
        ->expectsQuestion('Repeat the password', 'second-long-password')
        ->assertSuccessful();

    expect(Hash::check('second-long-password', $admin->fresh()->password))->toBeTrue()
        ->and(User::count())->toBe(1);

    $this->artisan('admin:create', ['email' => 'second@example.com'])->assertFailed();
    expect(User::count())->toBe(1);
});

it('does not turn an existing account into the administrator', function () {
    $student = account('student');

    $this->artisan('admin:create', ['email' => $student->email])->assertFailed();

    expect($student->fresh()->hasRole('admin'))->toBeFalse();
});

it('rejects a short or mistyped administrator password', function (string $password, string $repeat) {
    $this->artisan('admin:create', ['email' => 'root@example.com'])
        ->expectsQuestion('Password (hidden, at least 12 characters)', $password)
        ->expectsQuestion('Repeat the password', $repeat)
        ->assertFailed();

    expect(User::count())->toBe(0);
})->with([['short', 'short'], ['first-long-password', 'other-long-password']]);
