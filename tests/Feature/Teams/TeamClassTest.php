<?php

/* PRD-16 CLS-3: a team belongs to exactly one class. */

use App\Enums\TeamJoinMode;
use App\Models\Enrollment;
use App\Models\PblBlock;
use App\Models\Team;
use App\Models\User;
use App\Services\TeamService;
use Database\Seeders\ReferenceSeeder;

beforeEach(function () {
    (new ReferenceSeeder)->run();
    config(['inertia.ssr.enabled' => false]);

    $this->block = PblBlock::factory()->create();
    $this->service = app(TeamService::class);

    $student = fn (string $class) => tap(User::factory()->create(), function (User $user) use ($class) {
        $user->assignRole('student');
        enroll($this->block, $user, $class);
    });
    $this->ani = $student('3A');
    $this->adi = $student('3A');
    $this->budi = $student('3B');
    $this->lecturer = tap(User::factory()->create())->assignRole('lecturer');
    $this->admin = tap(User::factory()->create())->assignRole('admin');
});

function classOf(User $student, PblBlock $block): string
{
    return Enrollment::where('pbl_block_id', $block->id)->where('user_id', $student->id)->value('class_group_id');
}

it('gives a team the class of the student who creates it', function () {
    $team = $this->service->create($this->block, $this->ani, ['name' => 'A']);

    expect($team->class_group_id)->toBe(classOf($this->ani, $this->block));
});

it('refuses a student of another class who joins', function () {
    $team = $this->service->create($this->block, $this->ani, ['name' => 'A']);

    expect(fn () => $this->service->join($team, $this->budi))->toThrow(DomainException::class, 'kelas');
    $this->actingAs($this->budi)->post(route('teams.join', $team))->assertSessionHasErrors('team');

    $this->service->join($team, $this->adi);
    expect($team->members()->count())->toBe(2);
});

it('refuses to assign a student of another class', function () {
    $team = $this->service->create($this->block, $this->ani, ['name' => 'A']);

    expect(fn () => $this->service->assignMember($team, $this->budi, $this->admin))->toThrow(DomainException::class, 'kelas')
        ->and($team->members()->count())->toBe(1);
});

it('leaves a team created by staff without a class until its first student', function (string $how) {
    $team = $this->service->create($this->block, $this->lecturer, ['name' => 'S', 'join_mode' => TeamJoinMode::Open]);
    expect($team->class_group_id)->toBeNull();

    $how === 'join'
        ? $this->service->join($team, $this->budi)
        : $this->service->assignMember($team, $this->budi, $this->admin);

    expect($team->fresh()->class_group_id)->toBe(classOf($this->budi, $this->block));
    expect(fn () => $this->service->join($team->fresh(), $this->ani))->toThrow(DomainException::class, 'kelas');
})->with(['join', 'assignment']);

it('claims no class when the join is refused for another reason', function () {
    $team = Team::factory()->forBlock($this->block->id)->create(['max_members' => 0]);

    expect(fn () => $this->service->join($team, $this->ani))->toThrow(DomainException::class, 'penuh')
        ->and($team->fresh()->class_group_id)->toBeNull();
});

it('refuses a team from a student who is not enrolled', function () {
    $stranger = tap(User::factory()->create())->assignRole('student');

    expect(fn () => $this->service->create($this->block, $stranger, ['name' => 'X']))
        ->toThrow(DomainException::class, 'tidak terdaftar');
});

it('offers no join button to another class', function () {
    $team = $this->service->create($this->block, $this->ani, ['name' => 'A']);

    foreach ([[$this->adi, true], [$this->budi, false]] as [$user, $offered]) {
        app()->forgetScopedInstances();
        $this->actingAs($user)->get(route('teams.index', ['block_id' => $this->block->id]))
            ->assertInertia(fn ($page) => $page->where('teams.data.0.can.join', $offered));
    }
});
