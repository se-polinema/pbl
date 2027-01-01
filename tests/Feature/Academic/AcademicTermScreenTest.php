<?php

/* The admin's academic terms screen (PRD-18). */

use App\Enums\SemesterType;
use App\Models;
use Database\Seeders\ReferenceSeeder;

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
    (new ReferenceSeeder)->run();
    $this->admin = tap(Models\User::factory()->create())->assignRole('admin');
    $this->term = Models\AcademicTerm::factory()->create([
        'semester_type' => SemesterType::Odd, 'academic_year' => 2026,
        'start_date' => '2026-09-01', 'end_date' => '2027-01-31', 'is_active' => true,
    ]);
    $this->data = ['semester_type' => 'even', 'academic_year' => 2026, 'start_date' => '2027-02-01', 'end_date' => '2027-06-30'];
});

it('lists the terms', function () {
    $this->actingAs($this->admin)->get(route('admin.terms.index'))->assertOk()
        ->assertInertia(fn ($page) => $page->component('Admin/Terms')
            ->where('terms.0.label', 'Ganjil 2026/2027')
            ->where('terms.0.can.delete', false));
});

it('creates a term named from its semester and year', function () {
    $this->actingAs($this->admin)->post(route('admin.terms.store'), $this->data)->assertSessionHasNoErrors();

    $term = Models\AcademicTerm::where('academic_year', 2026)->where('semester_type', 'even')->sole();

    expect([$term->name, $term->code, $term->is_active])->toBe(['Genap 2026/2027', '2026/2027-2', false]);
});

it('keeps one term per semester and year', function () {
    $this->actingAs($this->admin)->post(route('admin.terms.store'), ['semester_type' => 'odd'] + $this->data)
        ->assertSessionHasErrors('academic_year');

    expect(Models\AcademicTerm::count())->toBe(1);
});

it('refuses dates that overlap another term', function (string $start, string $end) {
    $this->actingAs($this->admin)->post(route('admin.terms.store'), ['start_date' => $start, 'end_date' => $end] + $this->data)
        ->assertSessionHasErrors('start_date');
})->with([
    'starting inside' => ['2027-01-31', '2027-06-30'],
    'ending inside' => ['2026-03-01', '2026-09-01'],
    'around it' => ['2026-08-01', '2027-03-01'],
]);

it('refuses an end before the start', function () {
    $this->actingAs($this->admin)->post(route('admin.terms.store'), ['end_date' => '2027-01-15'] + $this->data)
        ->assertSessionHasErrors('end_date');
});

it('edits a term without tripping over itself', function () {
    $this->actingAs($this->admin)->patch(route('admin.terms.update', $this->term), [
        'semester_type' => 'odd', 'academic_year' => 2026, 'start_date' => '2026-08-24', 'end_date' => '2027-01-31',
    ])->assertSessionHasNoErrors();

    expect($this->term->fresh()->start_date->toDateString())->toBe('2026-08-24');
});

it('keeps the start date once a block of the term has logbooks', function () {
    $block = Models\PblBlock::factory()->create(['academic_term_id' => $this->term->id]);
    $team = Models\Team::factory()->create(['pbl_block_id' => $block->id]);
    Models\Logbook::factory()->create([
        'team_id' => $team->id, 'milestone_id' => Models\Milestone::factory()->create(['pbl_block_id' => $block->id])->id,
    ]);
    $data = ['semester_type' => 'odd', 'academic_year' => 2026, 'start_date' => '2026-08-24', 'end_date' => '2027-02-15'];

    $this->actingAs($this->admin)->patch(route('admin.terms.update', $this->term), $data)
        ->assertSessionHasErrors('start_date');
    $this->actingAs($this->admin)->patch(route('admin.terms.update', $this->term), ['start_date' => '2026-09-01'] + $data)
        ->assertSessionHasNoErrors();

    expect($this->term->fresh()->end_date->toDateString())->toBe('2027-02-15');
});

it('deletes a term that nothing refers to', function () {
    $this->actingAs($this->admin)->post(route('admin.terms.store'), $this->data);
    $term = Models\AcademicTerm::where('semester_type', 'even')->sole();

    $this->actingAs($this->admin)->delete(route('admin.terms.destroy', $term))->assertSessionHasNoErrors();

    expect(Models\AcademicTerm::count())->toBe(1);
});

it('keeps a term that something refers to, and the active one', function (Closure $use) {
    $term = Models\AcademicTerm::factory()->create();
    $use($term);

    $this->actingAs($this->admin)->delete(route('admin.terms.destroy', $term))->assertRedirect()->assertSessionHasErrors('term');

    expect($term->fresh())->not->toBeNull();
})->with([
    'a block' => [fn ($term) => Models\PblBlock::factory()->create(['academic_term_id' => $term->id])],
    'a class' => [fn ($term) => Models\ClassGroup::factory()->create(['academic_term_id' => $term->id])],
    'a student status' => [fn ($term) => Models\StudentTermStatus::create([
        'user_id' => Models\User::factory()->create()->id, 'academic_term_id' => $term->id, 'status' => 'on_leave',
    ])],
    'being active' => [fn ($term) => $term->update(['is_active' => true])],
]);
