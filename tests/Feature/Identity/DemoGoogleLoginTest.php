<?php

use App\Models\User;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

beforeEach(function () {
    $this->seed(ReferenceSeeder::class);
    config(['demo.google_login' => true, 'services.google.staff_domain' => 'polinema.ac.id']);
});

function googleStaff(array $attributes, string $role = 'lecturer'): User
{
    $user = User::factory()->create($attributes);
    $user->assignRole($role);

    return $user;
}

test('the Google button leads to the simulated account chooser', function () {
    googleStaff(['email' => 'lecturer1@demo.test']);

    $this->get(route('auth.google'))->assertRedirect(route('auth.google.demo'));

    $this->get(route('auth.google.demo'))->assertOk()->assertInertia(fn ($page) => $page
        ->component('Auth/DemoGoogle')
        ->where('accounts.0.email', 'lecturer1@demo.test'));
});

test('seeded demo staff sign in without their row being changed', function () {
    $user = googleStaff(['email' => 'lecturer1@demo.test']);

    $this->post(route('auth.google.demo.store'), ['email' => 'lecturer1@demo.test'])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->google_id)->toBeNull();
});

test('a pre-created staff account is linked by the real linking rules', function () {
    $user = googleStaff(['email' => 'new.lecturer@polinema.ac.id', 'password' => null, 'google_id' => null]);

    $this->post(route('auth.google.demo.store'), ['email' => 'new.lecturer@polinema.ac.id'])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->google_id)->not->toBeNull();
});

test('accounts that real Google sign-in would refuse are refused', function (string $email) {
    googleStaff(['email' => 'student1@demo.test'], 'student');
    googleStaff(['email' => 'has.password@polinema.ac.id']);
    googleStaff(['email' => 'someone@example.org', 'password' => null]);

    $this->post(route('auth.google.demo.store'), ['email' => $email])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('google');

    $this->assertGuest();
})->with([
    'student' => 'student1@demo.test',
    'unknown address' => 'nobody@polinema.ac.id',
    'account with a password' => 'has.password@polinema.ac.id',
    'outside the staff domain' => 'someone@example.org',
]);

test('it does not exist when the switch is off', function () {
    config(['demo.google_login' => false]);
    googleStaff(['email' => 'lecturer1@demo.test']);

    $this->get(route('auth.google.demo'))->assertNotFound();
    $this->post(route('auth.google.demo.store'), ['email' => 'lecturer1@demo.test'])->assertNotFound();
    expect($this->get(route('auth.google'))->headers->get('Location'))->toContain('accounts.google.com');
});

test('it does not exist outside local and testing, even with the switch on', function (string $environment) {
    googleStaff(['email' => 'lecturer1@demo.test']);
    app()->detectEnvironment(fn () => $environment);
    $this->withoutMiddleware(PreventRequestForgery::class);

    $this->get(route('auth.google.demo'))->assertNotFound();
    $this->post(route('auth.google.demo.store'), ['email' => 'lecturer1@demo.test'])->assertNotFound();
    $this->assertGuest();
})->with(['production', 'staging']);
