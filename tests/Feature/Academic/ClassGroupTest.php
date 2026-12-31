<?php

/* PRD-16 CLS-1, CLS-2, CLS-4, CLS-5: a class is a record that enrollments refer to. */

use App\Models\ClassGroup;
use App\Models\Enrollment;
use App\Models\PblBlock;
use App\Models\User;
use App\Services\PblBlockService;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    (new ReferenceSeeder)->run();
    config(['inertia.ssr.enabled' => false]);

    $this->block = PblBlock::factory()->create();
    $this->coordinator = tap(User::factory()->create(['study_program_id' => $this->block->study_program_id]))
        ->assignRole('program_coordinator');
});

function classStudent(): User
{
    return tap(User::factory()->create())->assignRole('student');
}

function classAttributes(PblBlock $block, array $extra = []): array
{
    return $extra + ['study_program_id' => $block->study_program_id, 'academic_term_id' => $block->academic_term_id];
}

function importInto($test, PblBlock $block, string $className, string $rows)
{
    return $test->actingAs($test->coordinator)->post(route('students.import.post', $block), [
        'file'       => UploadedFile::fake()->createWithContent('students.csv', "nim,name\n".$rows),
        'class_name' => $className,
    ]);
}

it('keeps a class name unique within its study program and term', function () {
    ClassGroup::create(classAttributes($this->block, ['name' => '3B-TI']));

    expect(fn () => DB::transaction(fn () => ClassGroup::create(classAttributes($this->block, ['name' => ' 3b-ti ']))))
        ->toThrow(UniqueConstraintViolationException::class);

    // The same name in another program or term is another class.
    $other = PblBlock::factory()->create();
    ClassGroup::create(classAttributes($other, ['name' => '3B-TI']));

    expect(ClassGroup::where('name', '3B-TI')->count())->toBe(2);
});

it('ends two differently typed imports in one class', function () {
    importInto($this, $this->block, '3b-ti', "2341760111,Ani\n")->assertSessionHasNoErrors();
    importInto($this, $this->block, '3B-TI ', "2341760222,Budi\n")->assertSessionHasNoErrors();

    expect(ClassGroup::pluck('name')->all())->toBe(['3B-TI'])
        ->and(Enrollment::where('class_group_id', ClassGroup::value('id'))->count())->toBe(2);
});

it('holds several classes in one block', function () {
    importInto($this, $this->block, '3A-TI', "2341760111,Ani\n");
    importInto($this, $this->block, '3B - ti', "2341760222,Budi\n");

    expect(Enrollment::with('classGroup')->get()->pluck('classGroup.name')->sort()->values()->all())
        ->toBe(['3A-TI', '3B-TI']);
});

it('creates no class when the import enrolls nobody', function () {
    importInto($this, $this->block, '3A-TI', "bad,Ani\n");

    expect(ClassGroup::count())->toBe(0);
});

it('refuses to enroll into a class of another study program or term', function () {
    $foreign = ClassGroup::factory()->create();
    $student = classStudent();

    expect(fn () => app(PblBlockService::class)->enrollStudents($this->block, [$student->id], $foreign))
        ->toThrow(DomainException::class);

    $this->actingAs($this->coordinator)
        ->post(route('blocks.enroll', $this->block), ['student_ids' => [$student->id], 'class_group_id' => $foreign->id])
        ->assertSessionHasErrors('class_group_id');

    expect(Enrollment::count())->toBe(0);
});

it('requires a class to enroll', function () {
    $this->actingAs($this->coordinator)
        ->post(route('blocks.enroll', $this->block), ['student_ids' => [classStudent()->id]])
        ->assertSessionHasErrors('class_group_id');
});

it('enrolls into the picked class and offers only the classes of the block', function () {
    $class = ClassGroup::create(classAttributes($this->block, ['name' => '3A-TI']));
    ClassGroup::factory()->create();
    $student = classStudent();

    $this->actingAs($this->coordinator)
        ->post(route('blocks.enroll', $this->block), ['student_ids' => [$student->id], 'class_group_id' => $class->id])
        ->assertSessionHasNoErrors();

    expect(Enrollment::sole()->class_group_id)->toBe($class->id);

    $this->get(route('blocks.show', $this->block))->assertInertia(fn ($page) => $page
        ->has('classGroups', 1)
        ->where('classGroups.0.name', '3A-TI')
        ->where('block.enrollments.0.class_group.name', '3A-TI'));
    $this->get(route('students.import', $this->block))->assertInertia(fn ($page) => $page->has('classGroups', 1));
});

it('lets a program coordinator create, rename and delete a class of their program', function () {
    $data = classAttributes($this->block, ['name' => ' 3a-ti ']);

    $this->actingAs($this->coordinator)->post(route('classes.store'), $data)->assertSessionHasNoErrors();
    $class = ClassGroup::sole();
    expect($class->name)->toBe('3A-TI');

    $this->post(route('classes.store'), ['name' => '3A - TI'] + $data)->assertSessionHasErrors('name');
    $this->patch(route('classes.update', $class), ['name' => '3c-ti'])->assertSessionHasNoErrors();
    expect($class->fresh()->name)->toBe('3C-TI');

    $this->delete(route('classes.destroy', $class))->assertSessionHasNoErrors();
    expect(ClassGroup::count())->toBe(0);
});

it('does not delete a class that is in use', function () {
    $enrollment = enroll($this->block, classStudent(), '3A-TI');

    $this->actingAs($this->coordinator)->delete(route('classes.destroy', $enrollment->class_group_id))
        ->assertSessionHasErrors('class');

    expect(ClassGroup::count())->toBe(1);
});

it('keeps a program coordinator out of other study programs', function () {
    $foreign = ClassGroup::factory()->create();
    ClassGroup::create(classAttributes($this->block, ['name' => '3A-TI']));

    $this->actingAs($this->coordinator);
    $this->post(route('classes.store'), [
        'name' => '3Z', 'study_program_id' => $foreign->study_program_id, 'academic_term_id' => $foreign->academic_term_id,
    ])->assertForbidden();
    $this->patch(route('classes.update', $foreign), ['name' => '3Z'])->assertForbidden();
    $this->delete(route('classes.destroy', $foreign))->assertForbidden();

    $this->withSession(['active_term_id' => $this->block->academic_term_id])->get(route('classes.index'))
        ->assertInertia(fn ($page) => $page->component('Classes/Index')
            ->has('classGroups', 1)
            ->has('studyPrograms', 1));
});
