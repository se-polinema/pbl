<?php

/* Roster management, section 1: a student is in one class per term, with a status (PRD-17). */

use App\Enums\StudentStatus;
use App\Models;
use App\Services\PblBlockService;
use Spatie\Activitylog\Models\Activity;

require_once __DIR__.'/../Authorization/world.php';

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
    $this->w = authWorld();
    $this->blocks = app(PblBlockService::class);
    $this->student = tap(Models\User::factory()->create(['name' => 'Sari', 'nim' => '2341720001']))->assignRole('student');
});

function rosterAs($test, Models\User $user, string $method, string $url, array $data = [])
{
    app()->forgetScopedInstances();

    return $test->actingAs($user)->call($method, $url, $data);
}

function rosterProps($test, Models\User $user, string $url): array
{
    return json_decode(json_encode(rosterAs($test, $user, 'GET', $url)->assertOk()->viewData('page')['props']), true);
}

function classOfStudent(Models\User $student, string $termId): ?string
{
    return Models\ClassMember::where('user_id', $student->id)->where('academic_term_id', $termId)->value('class_group_id');
}

function secondBlock($test): Models\PblBlock
{
    return Models\PblBlock::factory()->create([
        'study_program_id' => $test->w->programA->id, 'academic_term_id' => $test->w->term->id,
    ]);
}

it('puts an enrolled student on the class list of the term', function () {
    enroll($this->w->block, $this->student, '3A');

    expect(classOfStudent($this->student, $this->w->term->id))->toBe($this->w->classGroup->id);
});

it('keeps one class a term, following a move to another class', function () {
    $enrollment = enroll($this->w->block, $this->student, '3A');
    $other = enroll($second = secondBlock($this), $this->student, '3A');
    $to = $this->blocks->classNamed($this->w->block, '3B-TI');

    $this->blocks->moveToClass($enrollment, $to);

    expect(Models\ClassMember::where('user_id', $this->student->id)->count())->toBe(1)
        ->and(classOfStudent($this->student, $this->w->term->id))->toBe($to->id)
        ->and($other->fresh()->class_group_id)->toBe($to->id);
});

it('lets the coordinator add a student to a class and move them to another', function () {
    rosterAs($this, $this->w->coordinator, 'POST', route('classes.students.store', $this->w->classGroup), ['user_id' => $this->student->id])
        ->assertSessionHasNoErrors();
    rosterAs($this, $this->w->coordinator, 'POST', route('classes.students.store', $this->w->emptyClassGroup), ['user_id' => $this->student->id])
        ->assertSessionHasNoErrors();

    expect(classOfStudent($this->student, $this->w->term->id))->toBe($this->w->emptyClassGroup->id)
        ->and(Activity::where('causer_id', $this->w->coordinator->id)->where('description', 'class changed')->exists())->toBeTrue();
});

it('refuses to move a student who is in a team', function () {
    $this->blocks->enrollStudents($this->w->block, [$this->student->id], $this->w->classGroup);
    Models\TeamMember::factory()->create(['team_id' => $this->w->team->id, 'user_id' => $this->student->id]);

    rosterAs($this, $this->w->coordinator, 'POST', route('classes.students.store', $this->w->emptyClassGroup), ['user_id' => $this->student->id])
        ->assertSessionHasErrors('user_id');

    expect(classOfStudent($this->student, $this->w->term->id))->toBe($this->w->classGroup->id);
});

it('shows the students of a class with their status', function () {
    enroll($this->w->block, $this->student, '3A');

    rosterAs($this, $this->w->coordinator, 'PUT', route('classes.students.status', [$this->w->classGroup, $this->student]), [
        'status' => 'on_leave', 'note' => 'Cuti satu semester',
    ])->assertSessionHasNoErrors();

    $props = rosterProps($this, $this->w->coordinator, route('classes.show', $this->w->classGroup));

    expect($props['students'])->toHaveCount(1)
        ->and($props['students'][0])->toMatchArray(['name' => 'Sari', 'status' => 'on_leave', 'note' => 'Cuti satu semester']);

    $status = Models\StudentTermStatus::sole();
    expect($status->set_by_id)->toBe($this->w->coordinator->id)
        ->and($status->academic_term_id)->toBe($this->w->term->id)
        ->and(Activity::where('subject_type', 'student_term_status')->where('causer_id', $this->w->coordinator->id)->exists())->toBeTrue();
});

it('removes a student from a class list only when no block has them', function () {
    enroll($this->w->block, $this->student, '3A');
    $url = route('classes.students.destroy', [$this->w->classGroup, $this->student]);

    rosterAs($this, $this->w->coordinator, 'DELETE', $url)->assertSessionHasErrors('user_id');

    Models\Enrollment::where('user_id', $this->student->id)->delete();
    rosterAs($this, $this->w->coordinator, 'DELETE', $url)->assertSessionHasNoErrors();

    expect(Models\ClassMember::where('user_id', $this->student->id)->exists())->toBeFalse();
});

it('is the work of the coordinator of the program only', function (string $actor) {
    enroll($this->w->block, $this->student, '3A');
    $user = $this->w->{$actor};

    rosterAs($this, $user, 'POST', route('classes.students.store', $this->w->emptyClassGroup), ['user_id' => $this->student->id])->assertForbidden();
    rosterAs($this, $user, 'PUT', route('classes.students.status', [$this->w->classGroup, $this->student]), ['status' => 'left'])->assertForbidden();
    rosterAs($this, $user, 'DELETE', route('classes.students.destroy', [$this->w->classGroup, $this->student]))->assertForbidden();
})->with(['admin', 'otherCoordinator', 'kaprodi', 'blockCoordinator', 'lecturer', 'student']);

it('does not take a student of another study program', function () {
    $this->student->forceFill(['study_program_id' => $this->w->programB->id])->save();

    rosterAs($this, $this->w->coordinator, 'POST', route('classes.students.store', $this->w->classGroup), ['user_id' => $this->student->id])
        ->assertSessionHasErrors('user_id');
});

it('enrolls a whole class into a block, active students only', function () {
    $away = tap(Models\User::factory()->create())->assignRole('student');
    foreach ([$this->student, $away] as $student) {
        rosterAs($this, $this->w->coordinator, 'POST', route('classes.students.store', $this->w->emptyClassGroup), ['user_id' => $student->id]);
    }
    rosterAs($this, $this->w->coordinator, 'PUT', route('classes.students.status', [$this->w->emptyClassGroup, $away]), ['status' => 'on_leave']);

    $block = secondBlock($this);
    rosterAs($this, $this->w->coordinator, 'POST', route('blocks.enroll-class', $block), ['class_group_id' => $this->w->emptyClassGroup->id])
        // The one on leave is named as left out.
        ->assertSessionHasErrors('enroll');

    expect(Models\Enrollment::where('pbl_block_id', $block->id)->pluck('user_id')->all())->toBe([$this->student->id]);
});

it('fills the class lists from the enrollments there already are', function () {
    // The world enrolls directly, as data from before the class lists does.
    Models\ClassMember::query()->delete();
    $migration = require database_path('migrations/2027_01_01_000003_create_class_roster_tables.php');
    $migration->fillFromEnrollments();

    expect(classOfStudent($this->w->student, $this->w->term->id))->toBe($this->w->classGroup->id)
        ->and(Models\ClassMember::count())->toBe(5);
});
