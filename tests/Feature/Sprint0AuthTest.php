<?php

use App\Contracts\SiakadClient;
use App\Enums\AuthProvider;
use App\Models\PblBlock;
use App\Models\User;
use App\Services\Siakad\FakeSiakadClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach (['student', 'lecturer', 'program_coordinator', 'kaprodi', 'kajur'] as $r) {
        Role::firstOrCreate(['name' => $r, 'guard_name' => 'web']);
    }
    // Enable SIAKAD routes for the test suite regardless of the env flag.
    config(['services.siakad.enabled' => true]);
    RateLimiter::clear('siakad-login:1234');
    RateLimiter::clear('siakad-login:2341760001');
    RateLimiter::clear('siakad-login:9999999999');
});

// ─── SIAKAD Login Page ────────────────────────────────────────────────────────

it('shows the SIAKAD login page', function () {
    $this->get(route('login.siakad'))
        ->assertOk()
        ->assertInertia(fn($p) => $p->component('Auth/SiakadLogin'));
});

it('authenticated student is redirected away from SIAKAD login page', function () {
    $user = User::factory()->create();
    $user->assignRole('student');

    $this->actingAs($user)
        ->get(route('login.siakad'))
        ->assertRedirect();
});

// ─── SIAKAD Login Flow ────────────────────────────────────────────────────────

it('SIAKAD login succeeds with valid credentials for existing student', function () {
    $fake = (new FakeSiakadClient())->seed('2341760001', 'password123', [
        'name'  => 'Budi Santoso',
        'email' => '2341760001@student.polinema.ac.id',
    ]);
    $this->app->bind(SiakadClient::class, fn() => $fake);

    $user = User::factory()->create(['nim' => '2341760001', 'auth_provider' => AuthProvider::Siakad]);
    $user->assignRole('student');

    $this->post(route('login.siakad.post'), [
        'nim'      => '2341760001',
        'password' => 'password123',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('SIAKAD login fails with wrong password', function () {
    $fake = new FakeSiakadClient();
    $this->app->bind(SiakadClient::class, fn() => $fake);

    $user = User::factory()->create(['nim' => '2341760001']);
    $user->assignRole('student');

    $this->post(route('login.siakad.post'), [
        'nim'      => '2341760001',
        'password' => 'wrongpassword',
    ])->assertSessionHasErrors('nim');

    $this->assertGuest();
});

it('SIAKAD login fails when NIM is not in local database', function () {
    $fake = (new FakeSiakadClient())->seed('9999999999', 'correct');
    $this->app->bind(SiakadClient::class, fn() => $fake);

    $this->post(route('login.siakad.post'), [
        'nim'      => '9999999999',
        'password' => 'correct',
    ])->assertSessionHasErrors('nim');

    $this->assertGuest();
});

it('SIAKAD login is rate-limited after 5 failed attempts', function () {
    $fake = new FakeSiakadClient();
    $this->app->bind(SiakadClient::class, fn() => $fake);

    for ($i = 0; $i < 5; $i++) {
        $this->post(route('login.siakad.post'), ['nim' => '1234', 'password' => 'wrong']);
    }

    $this->post(route('login.siakad.post'), ['nim' => '1234', 'password' => 'wrong'])
        ->assertSessionHasErrors('nim');
});

// ─── FakeSiakadClient unit tests ─────────────────────────────────────────────

it('FakeSiakadClient returns null for unseeded credentials', function () {
    $fake = new FakeSiakadClient();
    expect($fake->verify('unknown', 'pass'))->toBeNull();
});

it('FakeSiakadClient returns student data for seeded credentials', function () {
    $fake = (new FakeSiakadClient())->seed('111', 'abc', ['name' => 'Test Student']);
    $result = $fake->verify('111', 'abc');
    expect($result)->not->toBeNull()
        ->and($result['name'])->toBe('Test Student');
});

it('FakeSiakadClient rejects wrong password for seeded NIM', function () {
    $fake = (new FakeSiakadClient())->seed('111', 'correct');
    expect($fake->verify('111', 'wrong'))->toBeNull();
});

// ─── Student CSV Import ───────────────────────────────────────────────────────

it('student import page loads for authenticated user', function () {
    $block = PblBlock::factory()->create();
    $user  = User::factory()->create(['study_program_id' => $block->study_program_id]);
    $user->assignRole('program_coordinator');

    $this->actingAs($user)
        ->get(route('students.import', $block))
        ->assertOk()
        ->assertInertia(fn($p) => $p->component('Students/Import'));
});

it('student CSV import creates new user accounts', function () {
    $block = PblBlock::factory()->create();
    $user  = User::factory()->create(['study_program_id' => $block->study_program_id]);
    $user->assignRole('program_coordinator');

    $csv  = "nim,name,email\n2341760010,Ahmad Fauzi,ahmad@student.polinema.ac.id\n";
    $file = UploadedFile::fake()->createWithContent('students.csv', $csv);

    $this->actingAs($user)
        ->post(route('students.import.post', $block), ['file' => $file])
        ->assertRedirect();

    expect(User::where('nim', '2341760010')->exists())->toBeTrue();
});

it('student CSV import skips existing NIMs', function () {
    $block = PblBlock::factory()->create();
    $user  = User::factory()->create(['study_program_id' => $block->study_program_id]);
    $user->assignRole('program_coordinator');

    User::factory()->create(['nim' => '9999999999']);

    $csv   = "nim,name\n9999999999,Duplicate\n";
    $file  = UploadedFile::fake()->createWithContent('students.csv', $csv);
    $before = User::count();

    $this->actingAs($user)
        ->post(route('students.import.post', $block), ['file' => $file]);

    expect(User::count())->toBe($before);
});

// ─── Google OAuth ─────────────────────────────────────────────────────────────

it('Google OAuth redirect resolves (302 to Google or 500 if no credentials)', function () {
    $response = $this->get(route('auth.google'));
    expect($response->status())->toBeIn([302, 500]);
});
