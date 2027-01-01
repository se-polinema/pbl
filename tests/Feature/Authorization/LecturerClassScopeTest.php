<?php

/*
 * Lecturers are assigned to classes of a block. A lecturer without chosen
 * classes, and the block's coordinator lecturer, keep every class.
 */

use App\Enums\GateStatus;
use App\Models;

require_once __DIR__.'/world.php';

beforeEach(function () {
    Illuminate\Support\Facades\Notification::fake();
    config(['inertia.ssr.enabled' => false]);
});

/** The world with Team T in class 3A, a second class 3B, and `lecturer` limited to 3B. */
function classWorld(): object
{
    $w = authWorld();
    $w->team->update(['class_group_id' => $w->classGroup->id]);
    $w->class3B = Models\ClassGroup::factory()->create([
        'study_program_id' => $w->programA->id, 'academic_term_id' => $w->term->id, 'name' => '3B',
    ]);
    $w->otherTeam->update(['class_group_id' => $w->class3B->id]);
    assignClasses($w, $w->lecturer, [$w->class3B->id]);

    return $w;
}

function assignClasses(object $w, Models\User $lecturer, array $classIds): void
{
    $w->block->blockLecturers()->where('user_id', $lecturer->id)->get()
        ->each(fn ($assignment) => $assignment->classGroups()->sync($classIds));
}

it('keeps a lecturer out of the logbooks of classes they do not teach', function () {
    $w = classWorld();

    requestAs($this, $w->lecturer, 'GET', route('logbooks.index', $w->team))->assertForbidden();
    requestAs($this, $w->lecturer, 'GET', route('logbooks.index', $w->otherTeam))->assertOk();
    requestAs($this, $w->lecturer, 'POST', route('logbooks.reviews.store', $w->submittedLogbook), ['version' => 1, 'decision' => 'approve'])->assertForbidden();
    requestAs($this, $w->lecturer, 'POST', route('logbooks.reviews.resolve', [$w->revisedLogbook, $w->request]))->assertForbidden();
    requestAs($this, $w->lecturer, 'GET', route('reports.logbook', $w->team))->assertForbidden();
});

it('keeps a lecturer out of reviews, gates and individual results of other classes', function () {
    $w = classWorld();

    foreach (['deliverables.accept', 'deliverables.reject', 'deliverables.revision'] as $route) {
        requestAs($this, $w->lecturer, 'POST', route($route, $w->deliverable), ['reason' => 'r'])->assertForbidden();
    }
    foreach (['milestone-gates.approve', 'milestone-gates.reject'] as $route) {
        requestAs($this, $w->lecturer, 'POST', route($route, $w->gate))->assertForbidden();
    }
    requestAs($this, $w->lecturer, 'GET', route('contributions.show', $w->team))->assertForbidden();
    requestAs($this, $w->lecturer, 'POST', route('contributions.recalculate', $w->team))->assertForbidden();

    // Basic team information stays readable for the whole block.
    requestAs($this, $w->lecturer, 'GET', route('teams.show', $w->team))->assertOk();
    requestAs($this, $w->lecturer, 'GET', route('deliverables.show', $w->deliverable))->assertOk();
});

it('lets a lecturer with the class, with all classes, or coordinating the block review', function () {
    $w = classWorld();
    assignClasses($w, $w->blockCoordinator, [$w->class3B->id]);

    foreach (['lecturer2', 'blockCoordinator'] as $actor) {
        requestAs($this, $w->{$actor}, 'GET', route('logbooks.index', $w->team))->assertOk();
        requestAs($this, $w->{$actor}, 'POST', route('logbooks.reviews.store', $w->submittedLogbook), ['version' => 1, 'decision' => 'approve'])->assertRedirect();
        requestAs($this, $w->{$actor}, 'POST', route('milestone-gates.approve', $w->gate))->assertRedirect();
    }

    assignClasses($w, $w->lecturer, [$w->classGroup->id, $w->class3B->id]);
    requestAs($this, $w->lecturer, 'POST', route('logbooks.reviews.store', $w->submittedLogbook), ['version' => 1, 'decision' => 'approve'])->assertRedirect();
});

it('lets every lecturer of the block review a team without a class', function () {
    $w = classWorld();
    $w->team->update(['class_group_id' => null]);

    requestAs($this, $w->lecturer, 'POST', route('logbooks.reviews.store', $w->submittedLogbook), ['version' => 1, 'decision' => 'approve'])->assertRedirect();
});

it('does not change what the program coordinator may do', function () {
    $w = classWorld();

    requestAs($this, $w->coordinator, 'POST', route('milestone-gates.approve', $w->gate))->assertRedirect();
    requestAs($this, $w->coordinator, 'GET', route('logbooks.index', $w->team))->assertForbidden();
});

it('needs both the course and the class to grade with a rubric', function () {
    $w = classWorld();
    $grade = fn (Models\User $user) => requestAs($this, $user, 'POST', route('assessments.store', $w->team), [
        'rubric_id' => $w->rubric->id, 'deliverable_id' => $w->deliverable->id, 'scores' => ['c1' => 3],
    ]);

    // Right course, wrong class; right class, wrong course.
    $grade($w->lecturer)->assertForbidden();
    $grade($w->lecturer2)->assertForbidden();

    assignClasses($w, $w->lecturer, [$w->classGroup->id]);
    $grade($w->lecturer)->assertRedirect()->assertSessionHasNoErrors();

    expect(fn () => app(App\Services\GradingService::class)->grade($w->rubric, $w->otherTeam, $w->lecturer, $w->deliverable, []))
        ->toThrow(DomainException::class, 'course');
});

it('tells the milestone page which gates the viewer may decide', function () {
    $w = classWorld();
    Models\MilestoneGate::factory()->create(['team_id' => $w->otherTeam->id, 'milestone_id' => $w->milestone->id, 'status' => GateStatus::Pending]);

    $gates = requestAs($this, $w->lecturer, 'GET', route('milestones.show', $w->milestone))
        ->viewData('page')['props']['milestone']['gates'];

    expect(collect($gates)->pluck('can.decide', 'team_id')->all())
        ->toEqual([$w->team->id => false, $w->otherTeam->id => true]);
});

it('lets those who may edit the block choose the classes of an assignment', function () {
    $w = authWorld();
    $assignment = $w->block->blockLecturers()->where('user_id', $w->lecturer->id)->firstOrFail();
    $url = route('blocks.lecturers.classes', [$w->block, $assignment]);

    $this->actingAs($w->coordinator)->put($url, ['class_group_ids' => [$w->classGroup->id]])->assertSessionHasNoErrors();
    expect($assignment->classGroups()->pluck('name')->all())->toBe(['3A']);

    $this->actingAs($w->coordinator)->put($url, ['class_group_ids' => []])->assertSessionHasNoErrors();
    expect($assignment->classGroups()->count())->toBe(0);
});

it('refuses classes of another program or term, and assignments of another block', function () {
    $w = authWorld();
    $assignment = $w->block->blockLecturers()->where('user_id', $w->lecturer->id)->firstOrFail();
    $oldClass = Models\ClassGroup::factory()->create(['study_program_id' => $w->programA->id]);

    foreach ([$w->classGroupB->id, $oldClass->id] as $id) {
        $this->actingAs($w->coordinator)->put(route('blocks.lecturers.classes', [$w->block, $assignment]), ['class_group_ids' => [$id]])
            ->assertSessionHasErrors('class_group_ids.0');
    }

    $foreign = $w->blockB->blockLecturers()->firstOrFail();
    $this->actingAs($w->admin)->put(route('blocks.lecturers.classes', [$w->block, $foreign]), ['class_group_ids' => []])
        ->assertNotFound();

    expect($assignment->classGroups()->count())->toBe(0);
});

it('does not delete a class a lecturer is assigned to, which would widen their reach', function () {
    $w = authWorld();
    assignClasses($w, $w->lecturer, [$w->emptyClassGroup->id]);

    $this->actingAs($w->admin)->delete(route('classes.destroy', $w->emptyClassGroup))->assertSessionHasErrors('class');
    expect(Models\ClassGroup::whereKey($w->emptyClassGroup->id)->exists())->toBeTrue();
});

it('does not copy classes when a block is cloned', function () {
    $w = authWorld();
    assignClasses($w, $w->lecturer, [$w->classGroup->id]);

    $clone = app(App\Services\BlockCloneService::class)->clone($w->block, Models\AcademicTerm::factory()->create());

    expect($clone->blockLecturers()->withCount('classGroups')->get()->sum('class_groups_count'))->toBe(0)
        ->and($clone->blockLecturers()->count())->toBe(3);
});
