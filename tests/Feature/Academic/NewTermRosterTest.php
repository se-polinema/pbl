<?php

/* Roster management, section 2: filling a new term by rolling classes up or from a file (PRD-17). */

use App\Enums\StudentStatus;
use App\Models;
use App\Services\ClassRosterService;
use App\Services\PblBlockService;
use Illuminate\Http\UploadedFile;

require_once __DIR__.'/../Authorization/world.php';

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
    $this->w = authWorld();
    $this->w->term->update(['start_date' => '2026-02-01']);
    $this->next = Models\AcademicTerm::factory()->create(['start_date' => '2026-08-01']);
    $this->roster = app(ClassRosterService::class);

    $this->class = fn (string $name, ?Models\AcademicTerm $term = null) => Models\ClassGroup::factory()->create([
        'study_program_id' => $this->w->programA->id, 'academic_term_id' => ($term ?? $this->w->term)->id, 'name' => $name,
    ]);
    $this->student = function (string $nim, string $name, ?Models\ClassGroup $class = null, array $attributes = []) {
        $student = tap(Models\User::factory()->create($attributes + ['name' => $name, 'nim' => $nim, 'study_program_id' => $this->w->programA->id]))
            ->assignRole('student');
        if ($class) {
            $this->roster->place($student, $class);
        }

        return $student;
    };
});

function termAs($test, Models\User $user, string $method, string $url, array $data = [])
{
    app()->forgetScopedInstances();

    return $test->actingAs($user)->withSession(['active_term_id' => $test->next->id])->call($method, $url, $data);
}

function termProps($test, Models\User $user, string $method, string $url, array $data = []): array
{
    return json_decode(json_encode(termAs($test, $user, $method, $url, $data)->assertOk()->viewData('page')['props']), true);
}

function namesIn(Models\AcademicTerm $term, string $class): array
{
    return Models\ClassGroup::where('academic_term_id', $term->id)->where('name', $class)->first()
        ?->members()->with('user')->get()->pluck('user.name')->sort()->values()->all() ?? [];
}

function rollUpUrl($test, Models\ClassGroup ...$classes): string
{
    return route('classes.rollup', ['from' => $test->w->term->id, 'classes' => array_map(fn ($c) => $c->id, $classes)]);
}

it('previews a roll up without changing anything', function () {
    $two = ($this->class)('TI-2A');
    ($this->student)('2341720001', 'Ani', $two);
    $away = ($this->student)('2341720002', 'Budi', $two);
    $this->roster->setStatus($away, $this->w->term->id, StudentStatus::OnLeave, $this->w->coordinator);
    $before = Models\ClassGroup::count();

    $props = termProps($this, $this->w->coordinator, 'GET', rollUpUrl($this, $two));

    expect($props['preview'][0])->toMatchArray(['name' => 'TI-3A', 'level' => 3, 'graduates' => false])
        ->and(array_column($props['preview'][0]['carried'], 'name'))->toBe(['Ani'])
        ->and($props['preview'][0]['left'][0])->toMatchArray(['name' => 'Budi', 'reason' => 'On leave'])
        ->and(Models\ClassGroup::count())->toBe($before);
});

it('carries only the active students up a level', function () {
    $two = ($this->class)('TI-2A');
    ($this->student)('2341720001', 'Ani', $two);
    foreach (['2341720002' => StudentStatus::OnLeave, '2341720003' => StudentStatus::Left] as $nim => $status) {
        $this->roster->setStatus(($this->student)($nim, "Student {$nim}", $two), $this->w->term->id, $status, $this->w->coordinator);
    }

    termAs($this, $this->w->coordinator, 'POST', route('classes.rollup.store'), [
        'academic_term_id' => $this->next->id, 'from' => $this->w->term->id,
        'classes' => [['id' => $two->id, 'name' => 'ti-3a']],
    ])->assertSessionHasNoErrors();

    expect(namesIn($this->next, 'TI-3A'))->toBe(['Ani'])
        ->and(Models\ClassGroup::where('name', 'TI-3A')->where('academic_term_id', $this->next->id)->value('level'))->toBe(3)
        // The earlier list stays as it was.
        ->and(namesIn($this->w->term, 'TI-2A'))->toHaveCount(3);
});

it('marks the highest level as graduated instead of making a class', function () {
    $four = ($this->class)('TI-4A');
    $student = ($this->student)('2341720001', 'Ani', $four);

    termAs($this, $this->w->coordinator, 'POST', route('classes.rollup.store'), [
        'academic_term_id' => $this->next->id, 'from' => $this->w->term->id, 'classes' => [['id' => $four->id]],
    ])->assertSessionHasNoErrors();

    expect($this->roster->statusOf($student, $this->w->term->id))->toBe(StudentStatus::Graduated)
        ->and(Models\ClassGroup::where('academic_term_id', $this->next->id)->exists())->toBeFalse();
});

it('rolls up only classes of an earlier term and of the own program', function () {
    $two = ($this->class)('TI-2A');
    $later = ($this->class)('TI-2B', $this->next);
    $data = ['academic_term_id' => $this->next->id, 'from' => $this->w->term->id, 'classes' => [['id' => $two->id, 'name' => 'TI-3A']]];

    termAs($this, $this->w->coordinator, 'POST', route('classes.rollup.store'), ['from' => $this->next->id, 'classes' => [['id' => $later->id, 'name' => 'TI-3B']]] + $data)
        ->assertSessionHasErrors();
    termAs($this, $this->w->otherCoordinator, 'POST', route('classes.rollup.store'), $data)->assertSessionHasErrors();

    expect(Models\ClassGroup::whereIn('name', ['TI-3A', 'TI-3B'])->exists())->toBeFalse();
});

function upload($test, string $csv)
{
    return termAs($test, $test->w->coordinator, 'POST', route('classes.upload.preview'), [
        'file' => UploadedFile::fake()->createWithContent('list.csv', $csv),
    ]);
}

function uploadScenario($test): void
{
    $two = ($test->class)('TI-2A');
    ($test->student)('2341720001', 'Ani', $two);
    ($test->student)('2341720002', 'Budi', $two);
    ($test->student)('2341720003', 'Citra', $two);
    $test->csv = "nim,name,class,status\n"
        ."2341720001,Ani,TI-3B,\n"
        ."2341720002,Budi,TI-3A,on_leave\n"
        ."2341720009,Dewi,TI-3A,\n"
        ."12,Bad,TI-3A,\n"
        ."2341720010,Eka,TI-3A,asleep\n";
}

it('shows what a file would change and changes nothing', function () {
    uploadScenario($this);
    $counts = fn () => [Models\User::count(), Models\ClassGroup::count(), Models\ClassMember::count(), Models\StudentTermStatus::count()];
    $before = $counts();

    $props = json_decode(json_encode(upload($this, $this->csv)->assertOk()->viewData('page')['props']), true);
    $plan = $props['preview'];

    expect(array_column($plan['new'], 'name'))->toBe(['Dewi'])
        ->and(collect($plan['moves'])->pluck('to', 'name')->all())->toBe(['Ani' => 'TI-3B', 'Budi' => 'TI-3A'])
        ->and($plan['moves'][0]['from'])->toBe('TI-2A')
        ->and($plan['statuses'][0])->toMatchArray(['name' => 'Budi', 'from' => 'active', 'to' => 'on_leave'])
        ->and(array_column($plan['missing'], 'name'))->toBe(['Citra'])
        ->and(array_column($props['rejected'], 'row'))->toBe([5, 6])
        ->and($counts())->toBe($before);
});

it('applies a confirmed file, leaving missing students alone', function () {
    uploadScenario($this);
    $rows = json_decode(json_encode(upload($this, $this->csv)->viewData('page')['props']), true)['rows'];

    termAs($this, $this->w->coordinator, 'POST', route('classes.upload.store'), ['academic_term_id' => $this->next->id, 'rows' => $rows])
        ->assertSessionHasNoErrors();

    $dewi = Models\User::where('nim', '2341720009')->firstOrFail();
    $budi = Models\User::where('nim', '2341720002')->firstOrFail();

    expect(namesIn($this->next, 'TI-3A'))->toBe(['Budi', 'Dewi'])
        ->and(namesIn($this->next, 'TI-3B'))->toBe(['Ani'])
        ->and($dewi->isStudent())->toBeTrue()
        ->and($dewi->study_program_id)->toBe($this->w->programA->id)
        ->and($this->roster->statusOf($budi, $this->next->id))->toBe(StudentStatus::OnLeave)
        ->and(namesIn($this->w->term, 'TI-2A'))->toHaveCount(3);
});

it('keeps a recorded status when the file says nothing about it', function () {
    $ani = ($this->student)('2341720001', 'Ani');
    $this->roster->setStatus($ani, $this->next->id, StudentStatus::OnLeave, $this->w->coordinator);

    termAs($this, $this->w->coordinator, 'POST', route('classes.upload.store'), [
        'academic_term_id' => $this->next->id, 'rows' => [['nim' => '2341720001', 'name' => 'Ani', 'class' => 'TI-3A', 'status' => '']],
    ])->assertSessionHasNoErrors();

    expect($this->roster->statusOf($ani, $this->next->id))->toBe(StudentStatus::OnLeave);
});

it('refuses rows for accounts it may not touch', function () {
    ($this->student)('2341720001', 'Other', null, ['study_program_id' => $this->w->programB->id]);
    tap(Models\User::factory()->create(['nim' => '2341720002']))->assignRole('lecturer');

    $plan = json_decode(json_encode(upload($this, "nim,name,class\n2341720001,Other,TI-3A\n2341720002,Staff,TI-3A\n")->viewData('page')['props']), true)['preview'];

    expect(array_column($plan['refused'], 'nim'))->toBe(['2341720001', '2341720002'])
        ->and($plan['new'])->toBe([])->and($plan['moves'])->toBe([]);
});

it('is the work of the coordinator only', function (string $actor) {
    $user = $this->w->{$actor};

    termAs($this, $user, 'GET', route('classes.rollup'))->assertForbidden();
    termAs($this, $user, 'POST', route('classes.rollup.store'))->assertForbidden();
    termAs($this, $user, 'GET', route('classes.upload'))->assertForbidden();
    termAs($this, $user, 'POST', route('classes.upload.preview'))->assertForbidden();
    termAs($this, $user, 'POST', route('classes.upload.store'))->assertForbidden();
})->with(['admin', 'kaprodi', 'blockCoordinator', 'lecturer', 'student']);

it('says in the preview that a student in a team cannot change class', function () {
    $block = Models\PblBlock::factory()->create(['study_program_id' => $this->w->programA->id, 'academic_term_id' => $this->next->id]);
    $class = ($this->class)('TI-3A', $this->next);
    $ani = ($this->student)('2341720001', 'Ani');
    app(PblBlockService::class)->enrollStudents($block, [$ani->id], $class);
    $team = Models\Team::factory()->create(['pbl_block_id' => $block->id, 'class_group_id' => $class->id]);
    Models\TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $ani->id]);

    $plan = json_decode(json_encode(upload($this, "nim,name,class\n2341720001,Ani,TI-3B\n")->viewData('page')['props']), true)['preview'];

    expect($plan['moves'])->toBe([])
        ->and($plan['refused'][0]['reason'])->toContain('team');
});
