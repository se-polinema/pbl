<?php

use App\Models\PblBlock;
use App\Models\User;
use Database\Seeders\ReferenceSeeder;

beforeEach(function () {
    (new ReferenceSeeder)->run();
    config(['inertia.ssr.enabled' => false]);

    $this->block       = PblBlock::factory()->create();
    $this->coordinator = tap(User::factory()->create(['study_program_id' => $this->block->study_program_id]))
        ->assignRole('program_coordinator');
});

function pickable(array $attributes = [], string $role = 'student'): User
{
    return tap(User::factory()->create($attributes))->assignRole($role);
}

it('offers only students of the program who are not yet in the block', function () {
    $free     = pickable(['study_program_id' => $this->block->study_program_id]);
    $unplaced = pickable(['study_program_id' => null]);
    $enrolled = pickable(['study_program_id' => $this->block->study_program_id]);
    enroll($this->block, $enrolled);
    pickable(['study_program_id' => PblBlock::factory()->create()->study_program_id]);
    pickable(['study_program_id' => $this->block->study_program_id], 'lecturer');

    $offered = $this->actingAs($this->coordinator)->get(route('blocks.show', $this->block))
        ->viewData('page')['props']['candidates'];

    expect(collect($offered)->pluck('id')->all())->toEqualCanonicalizing([$free->id, $unplaced->id])
        ->and(array_keys($offered[0]))->toEqualCanonicalizing(['id', 'name', 'nim']);
});

it('offers nobody to a viewer who cannot enroll', function () {
    $student = pickable(['study_program_id' => $this->block->study_program_id]);
    enroll($this->block, $student);
    pickable(['study_program_id' => $this->block->study_program_id]);

    $this->actingAs($student)->get(route('blocks.show', $this->block))
        ->assertInertia(fn ($page) => $page->where('candidates', []));
});

it('refuses to enroll anyone but a student', function () {
    $lecturer = pickable(['study_program_id' => $this->block->study_program_id], 'lecturer');
    $class    = app(App\Services\PblBlockService::class)->classNamed($this->block, '3A');

    $this->actingAs($this->coordinator)
        ->post(route('blocks.enroll', $this->block), ['student_ids' => [$lecturer->id], 'class_group_id' => $class->id])
        ->assertSessionHasErrors('student_ids.0');

    expect($this->block->enrollments()->count())->toBe(0);
});
