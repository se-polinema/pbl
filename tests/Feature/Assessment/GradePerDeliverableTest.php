<?php

use App\Models\Assessment;
use App\Models\Deliverable;
use App\Models\Milestone;

require_once __DIR__.'/../Authorization/world.php';

function gradeDeliverable(object $w, ?string $deliverableId, int $score, array $data = [])
{
    return test()->actingAs($w->lecturer)->post(route('assessments.store', $w->team), [
        'rubric_id' => $w->rubric->id, 'scores' => ['c1' => $score], 'deliverable_id' => $deliverableId,
    ] + $data);
}

function laterDeliverable(object $w): Deliverable
{
    $milestone = Milestone::factory()->create(['pbl_block_id' => $w->block->id, 'sort_order' => 9]);

    return Deliverable::factory()->create(['team_id' => $w->team->id, 'milestone_id' => $milestone->id]);
}

it('keeps the grade of an earlier deliverable when a later one is graded', function () {
    $w     = authWorld();
    $later = laterDeliverable($w);

    gradeDeliverable($w, $w->deliverable->id, 4)->assertSessionHasNoErrors();
    gradeDeliverable($w, $later->id, 2)->assertSessionHasNoErrors();

    expect(Assessment::pluck('total_score', 'deliverable_id')->map(fn ($score) => (float) $score)->all())
        ->toEqual([$w->deliverable->id => 100.0, $later->id => 50.0]);
});

it('replaces the grade when the same deliverable is graded again', function () {
    $w = authWorld();

    gradeDeliverable($w, $w->deliverable->id, 4);
    gradeDeliverable($w, $w->deliverable->id, 3)->assertSessionHasNoErrors();

    expect((float) Assessment::sole()->total_score)->toBe(75.0);
});

it('restores a soft deleted grade when the deliverable is graded again', function () {
    $w = authWorld();
    gradeDeliverable($w, $w->deliverable->id, 4);
    Assessment::sole()->delete();

    gradeDeliverable($w, $w->deliverable->id, 2)->assertSessionHasNoErrors();

    expect((float) Assessment::sole()->total_score)->toBe(50.0);
});

it('requires a deliverable of the graded team', function (Closure $deliverableId) {
    $w = authWorld();

    gradeDeliverable($w, $deliverableId($w), 3)->assertSessionHasErrors('deliverable_id');

    expect(Assessment::count())->toBe(0);
})->with([
    'none'          => [fn () => null],
    'another team'  => [fn ($w) => Deliverable::factory()->create(['team_id' => $w->otherTeam->id, 'milestone_id' => $w->milestone->id])->id],
    'soft deleted'  => [fn ($w) => tap($w->deliverable)->delete()->id],
]);

it('offers the deliverables of each team on the grading page, in milestone order', function () {
    $w     = authWorld();
    $later = laterDeliverable($w);
    $w->milestone->update(['sort_order' => 1]);

    $this->actingAs($w->lecturer)->get(route('rubrics.show', $w->rubric))->assertInertia(fn ($page) => $page->where(
        'teams',
        fn ($teams) => collect(collect($teams)->firstWhere('id', $w->team->id)['deliverables'])->pluck('id')->all()
            === [$w->deliverable->id, $later->id],
    ));
});
