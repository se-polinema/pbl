<?php

/* The demo data of roster management (PRD-17). */

use App\Enums\StudentStatus;
use App\Models;
use Database\Seeders\Demo\DemoWorld;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

it('seeds classes to roll up, students on leave and gone, and earlier teams', function () {
    Storage::fake('public');
    Storage::fake('deliverables');
    Http::preventStrayRequests();
    config(['demo.bulk' => true, 'inertia.ssr.enabled' => false]);
    $this->seed();

    $previous = Models\AcademicTerm::where('is_active', false)->sole();
    $current = Models\AcademicTerm::where('is_active', true)->sole();
    $coordinator = Models\User::where('email', DemoWorld::email('coordinator'))->sole();
    $statuses = fn (Models\AcademicTerm $term) => Models\StudentTermStatus::where('academic_term_id', $term->id)->get()
        ->countBy(fn ($row) => $row->status->value)->all();

    expect($statuses($previous))->toEqual(['on_leave' => 1, 'left' => 1, 'graduated' => 5])
        ->and($statuses($current))->toEqual(['on_leave' => 1])
        ->and(Models\FormerTeamMember::count())->toBe(1);

    // Rolling the two second-year classes up carries the active students only.
    $classes = Models\ClassGroup::where('academic_term_id', $previous->id)->whereIn('name', ['TI-2J', 'TI-2K'])->pluck('id');
    $preview = json_decode(json_encode($this->actingAs($coordinator)
        ->get(route('classes.rollup', ['from' => $previous->id, 'classes' => $classes->all()]))
        ->assertOk()->viewData('page')['props']), true)['preview'];

    expect(array_column($preview, 'name'))->toBe(['TI-3J', 'TI-3K'])
        ->and(array_map(fn ($class) => count($class['carried']), $preview))->toBe([7, 7])
        ->and(array_map(fn ($class) => $class['left'][0]['reason'], $preview))->toBe([StudentStatus::OnLeave->label(), StudentStatus::Left->label()]);
});
