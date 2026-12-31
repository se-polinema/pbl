<?php

use App\Models\Enrollment;
use App\Models\PblBlock;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::firstOrCreate(['name' => 'student', 'guard_name' => 'web']);
    $this->block = PblBlock::factory()->create();
    Role::firstOrCreate(['name' => 'program_coordinator', 'guard_name' => 'web']);
    $this->coordinator = User::factory()->create(['study_program_id' => $this->block->study_program_id]);
    $this->coordinator->assignRole('program_coordinator');
});

function studentCsv(string $rows): UploadedFile
{
    return UploadedFile::fake()->createWithContent('students.csv', "nim,name\n".$rows);
}

it('creates, assigns the student role to and enrolls exactly the imported students', function () {
    $bystander = User::factory()->create(['nim' => '2341760999', 'auth_provider' => 'siakad']);

    $this->actingAs($this->coordinator)
        ->post(route('students.import.post', $this->block), [
            'file'       => studentCsv("2341760111,Ani\n2341760222,Budi\n"),
            'class_name' => '3A',
        ])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    $imported = User::whereIn('nim', ['2341760111', '2341760222'])->get();

    expect($imported)->toHaveCount(2)
        ->and($imported->every(fn (User $user) => $user->hasRole('student')))->toBeTrue()
        ->and(Enrollment::where('pbl_block_id', $this->block->id)->pluck('user_id')->sort()->values()->all())
        ->toBe($imported->pluck('id')->sort()->values()->all())
        ->and(Enrollment::where('user_id', $bystander->id)->exists())->toBeFalse();
});

it('enrolls a listed student whose account already exists without duplicating it', function () {
    $existing = User::factory()->create(['nim' => '2341760111']);
    $existing->assignRole('student');

    $this->actingAs($this->coordinator)->post(route('students.import.post', $this->block), [
        'file'       => studentCsv("2341760111,Ani\n"),
        'class_name' => '3A',
    ])->assertSessionHasNoErrors();

    expect(User::where('nim', '2341760111')->count())->toBe(1)
        ->and(Enrollment::where('user_id', $existing->id)->where('pbl_block_id', $this->block->id)->count())->toBe(1);
});

it('does not enroll an existing account that is not a student', function () {
    $staff = User::factory()->create(['nim' => '2341760111']);

    $this->actingAs($this->coordinator)->post(route('students.import.post', $this->block), [
        'file'       => studentCsv("2341760111,Ani\n"),
        'class_name' => '3A',
    ])->assertSessionHasNoErrors();

    expect(Enrollment::where('user_id', $staff->id)->exists())->toBeFalse()
        ->and($staff->fresh()->hasRole('student'))->toBeFalse();
});

it('creates students without enrolling them when no class name is given', function () {
    $this->actingAs($this->coordinator)->post(route('students.import.post', $this->block), [
        'file' => studentCsv("2341760111,Ani\n"),
    ])->assertSessionHasNoErrors();

    expect(User::where('nim', '2341760111')->first()?->hasRole('student'))->toBeTrue()
        ->and(Enrollment::count())->toBe(0);
});
