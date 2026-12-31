<?php

/* PRD-03 SEC-5, SEC-26, SEC-27: accounts come from an admin or an import. */

use App\Models\PblBlock;
use App\Models\User;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->seed(ReferenceSeeder::class);
    config(['inertia.ssr.enabled' => false]);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');
    $this->program = App\Models\StudyProgram::factory()->create(['code' => 'TI']);
});

function staffData(array $data = []): array
{
    return $data + ['name' => 'Dosen Baru', 'email' => 'baru@polinema.ac.id', 'roles' => ['lecturer'], 'study_program_id' => null, 'department_id' => null];
}

it('lets an admin pre-create a staff account that can only be linked by Google', function () {
    $this->actingAs($this->admin)->post(route('admin.staff.store'), staffData([
        'roles' => ['lecturer', 'program_coordinator'], 'study_program_id' => $this->program->id, 'email' => 'Baru@Polinema.ac.id',
    ]))->assertSessionHasNoErrors();

    $staff = User::where('email', 'baru@polinema.ac.id')->firstOrFail();

    expect($staff->password)->toBeNull()->and($staff->google_id)->toBeNull()
        ->and($staff->study_program_id)->toBe($this->program->id)
        ->and($staff->getRoleNames()->sort()->values()->all())->toBe(['lecturer', 'program_coordinator']);
});

it('validates a staff account', function (array $data, string $field) {
    $this->actingAs($this->admin)->post(route('admin.staff.store'), staffData($data))->assertSessionHasErrors($field);

    expect(User::count())->toBe(1);
})->with([
    'student domain' => [['email' => 'x@student.polinema.ac.id'], 'email'],
    'foreign domain' => [['email' => 'x@example.com'], 'email'],
    'student role' => [['roles' => ['student']], 'roles.0'],
    'admin role' => [['roles' => ['admin']], 'roles.0'],
    'no role' => [['roles' => []], 'roles'],
    'kaprodi without program' => [['roles' => ['kaprodi']], 'study_program_id'],
    'coordinator without program' => [['roles' => ['program_coordinator']], 'study_program_id'],
    'kajur without department' => [['roles' => ['kajur']], 'department_id'],
]);

it('lets an admin set the scope of an existing staff account', function () {
    $staff = User::factory()->create(['email' => 'lama@polinema.ac.id', 'password' => null]);
    $staff->assignRole('lecturer');

    $this->actingAs($this->admin)->patch(route('admin.staff.update', $staff), [
        'name' => 'Ketua', 'roles' => ['kajur'], 'department_id' => $this->program->department_id,
    ])->assertSessionHasNoErrors();

    expect($staff->fresh()->department_id)->toBe($this->program->department_id)
        ->and($staff->fresh()->getRoleNames()->all())->toBe(['kajur'])
        ->and($staff->fresh()->email)->toBe('lama@polinema.ac.id');
});

it('does not edit students, partners or administrators as staff', function (string $role) {
    $target = User::factory()->create();
    $target->assignRole($role);

    $this->actingAs($this->admin)->patch(route('admin.staff.update', $target), ['name' => 'X', 'roles' => ['lecturer']])->assertForbidden();

    expect($target->fresh()->getRoleNames()->all())->toBe([$role]);
})->with(['student', 'industry_partner', 'admin']);

it('imports staff from a spreadsheet and reports rejected rows', function () {
    $file = UploadedFile::fake()->createWithContent('staff.csv', "name,email,roles,study_program,department\n"
        ."Ani,ani@polinema.ac.id,lecturer,,\n"
        ."Budi,budi@polinema.ac.id,\"lecturer, kaprodi\",TI,\n"
        ."Cici,cici@student.polinema.ac.id,lecturer,,\n"
        ."Dodi,dodi@polinema.ac.id,kaprodi,XX,\n");

    $this->actingAs($this->admin)->post(route('admin.staff.import'), ['file' => $file])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('rejected', fn ($rows) => array_column($rows, 'row') === [4, 5]);

    expect(User::where('email', 'like', '%polinema.ac.id')->pluck('email')->sort()->values()->all())
        ->toBe(['ani@polinema.ac.id', 'budi@polinema.ac.id'])
        ->and(User::where('email', 'budi@polinema.ac.id')->first()->study_program_id)->toBe($this->program->id);
});

// ─── Student import ───────────────────────────────────────────────────────────

function importStudents($test, string $csv)
{
    $block = PblBlock::factory()->create();

    return $test->actingAs($test->admin)->post(route('students.import.post', $block), [
        'file' => UploadedFile::fake()->createWithContent('students.csv', $csv),
    ]);
}

it('rejects invalid student rows without creating anything for them', function () {
    User::factory()->create(['email' => 'taken@student.polinema.ac.id']);

    importStudents($this, "nim,name,email\n"
        ."2341760001,Ani,\n"
        ."abc,Salah NIM,\n"
        ."2341760003,,\n"
        .'2341760004,'.str_repeat('x', 256).",\n"
        ."2341760005,Email Terpakai,taken@student.polinema.ac.id\n"
        ."2341760006,Email Salah,not-an-email\n"
        ."2341760007,Email Sama,2341760001@student.polinema.ac.id\n")
        ->assertSessionHasNoErrors()
        ->assertSessionHas('rejected', fn ($rows) => array_column($rows, 'row') === [3, 4, 5, 6, 7, 8]);

    expect(User::whereNotNull('nim')->pluck('nim')->all())->toBe(['2341760001']);
});

it('gives imported students a random password nobody knows', function () {
    importStudents($this, "nim,name\n2341760001,Ani\n2341760002,Budi\n");

    $students = User::whereNotNull('nim')->get();

    expect($students)->toHaveCount(2);
    foreach ($students as $student) {
        expect($student->password)->not->toBeNull()
            ->and(Hash::check('', $student->password))->toBeFalse()
            ->and(Hash::check($student->nim, $student->password))->toBeFalse()
            ->and($student->maySignInWithPassword())->toBeFalse();
    }
});

it('refuses a file with more rows than the cap and creates nobody', function () {
    config(['import.max_rows' => 2]);

    importStudents($this, "nim,name\n2341760001,A\n2341760002,B\n2341760003,C\n")->assertSessionHasErrors('file');

    expect(User::whereNotNull('nim')->count())->toBe(0);
});
