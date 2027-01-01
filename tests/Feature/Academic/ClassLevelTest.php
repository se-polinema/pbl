<?php

/* A class has a level (Tingkat 1 to 4), taken from its name and correctable by the coordinator. */

use App\Models\ClassGroup;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../Authorization/world.php';

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
});

it('takes the level from the name when a class is created', function (string $name, ?int $level) {
    $w = authWorld();

    $class = app(App\Services\PblBlockService::class)->classNamed($w->block, $name);

    expect($class->fresh()->level)->toBe($level);
})->with([
    ['TI-3B', 3], ['ti-2i', 2], ['SIB-4A', 4], ['1C', 1], ['3B-TI', 3], ['TI3C', 3], ['D4-2A', 2],
    ['TI-7A', null], ['Reguler', null], ['TI-2023', null],
]);

it('lets the coordinator set and correct the level', function () {
    $w = authWorld();
    $this->actingAs($w->coordinator);

    $this->post(route('classes.store'), [
        'study_program_id' => $w->programA->id, 'academic_term_id' => $w->term->id, 'name' => 'Karyawan', 'level' => 2,
    ])->assertSessionHasNoErrors();
    $class = ClassGroup::where('name', 'KARYAWAN')->firstOrFail();
    expect($class->level)->toBe(2);

    $this->patch(route('classes.update', $class), ['name' => 'Karyawan', 'level' => 3])->assertSessionHasNoErrors();
    expect($class->fresh()->level)->toBe(3);

    // Renaming alone keeps it; an explicit blank removes it.
    $this->patch(route('classes.update', $class), ['name' => 'TI-1Z'])->assertSessionHasNoErrors();
    expect($class->fresh()->level)->toBe(3);
    $this->patch(route('classes.update', $class), ['name' => 'TI-1Z', 'level' => null])->assertSessionHasNoErrors();
    expect($class->fresh()->level)->toBeNull();

    $this->patch(route('classes.update', $class), ['name' => 'TI-1Z', 'level' => 5])->assertSessionHasErrors('level');
});

it('sends each class with its level to the Classes page', function () {
    $w = authWorld();

    $classes = $this->actingAs($w->coordinator)->get(route('classes.index'))->assertOk()->viewData('page')['props']['classGroups'];

    expect(collect($classes)->pluck('level', 'name')->all())->toBe(['3A' => 3, '3Z' => 3]);
});

it('fills the level of existing classes from their names when migrating', function () {
    $w = authWorld();
    $migration = require database_path('migrations/2027_01_01_000002_add_level_to_class_groups_table.php');

    $migration->down();
    $migration->up();

    expect(DB::table('class_groups')->orderBy('name')->pluck('level', 'name')->map(fn ($level) => (int) $level)->all())
        ->toBe(['3A' => 3, '3B' => 3, '3Z' => 3]);
});
