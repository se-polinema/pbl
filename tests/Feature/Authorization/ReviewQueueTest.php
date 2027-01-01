<?php

/* The Review queue: what waits for a lecturer, and that every figure of it agrees. */

use App\Enums\LogbookStatus;
use App\Models;

require_once __DIR__.'/world.php';

beforeEach(function () {
    Illuminate\Support\Facades\Notification::fake();
    config(['inertia.ssr.enabled' => false]);
});

/** Team T (3A) and Team U (3B), each with a submitted logbook; Team T also a deliverable and a gate. */
function queueWorld(): object
{
    $w = authWorld();
    $w->team->update(['class_group_id' => $w->classGroup->id]);
    $w->class3B = Models\ClassGroup::factory()->create([
        'study_program_id' => $w->programA->id, 'academic_term_id' => $w->term->id, 'name' => '3B',
    ]);
    $w->otherTeam->update(['class_group_id' => $w->class3B->id]);
    $w->otherLogbook = Models\Logbook::factory()->create([
        'team_id' => $w->otherTeam->id, 'user_id' => $w->otherStudent->id, 'milestone_id' => $w->milestone->id,
        'status' => LogbookStatus::Submitted, 'submitted_at' => now(),
    ]);

    return $w;
}

function queueProps($test, Models\User $user, array $query = []): array
{
    app()->forgetScopedInstances();

    return $test->actingAs($user)->get(route('review.index', $query))->assertOk()->viewData('page')['props'];
}

/** @return list<string> "class team type" of every row, in page order */
function queueRows(array $props): array
{
    return collect($props['groups'])->flatMap(fn ($group) => collect($group['teams'])->flatMap(
        fn ($team) => collect($team['items'])->map(fn ($item) => "{$group['class']} {$team['name']} {$item['type']->value}"),
    ))->all();
}

it('lists submitted logbooks, deliverables to review and pending gates by class and team', function () {
    $w = queueWorld();

    expect(queueRows(queueProps($this, $w->lecturer)))->toEqualCanonicalizing([
        '3A Team T logbooks', '3A Team T deliverables', '3A Team T gates', '3B Team U logbooks',
    ])->and(collect(queueProps($this, $w->lecturer)['groups'])->pluck('class')->all())->toBe(['3A', '3B']);
});

it('shows only the classes the lecturer teaches', function () {
    $w = queueWorld();
    $w->block->blockLecturers()->where('user_id', $w->lecturer->id)->firstOrFail()->classGroups()->sync([$w->class3B->id]);

    expect(queueRows(queueProps($this, $w->lecturer)))->toBe(['3B Team U logbooks'])
        ->and(queueProps($this, $w->lecturer)['counts']['total'])->toBe(1)
        ->and(queueProps($this, $w->outsideLecturer)['counts']['total'])->toBe(0);
});

it('filters by type and class', function () {
    $w = queueWorld();

    expect(queueRows(queueProps($this, $w->lecturer, ['type' => 'logbooks'])))->toBe(['3A Team T logbooks', '3B Team U logbooks'])
        ->and(queueRows(queueProps($this, $w->lecturer, ['class' => $w->class3B->id])))->toBe(['3B Team U logbooks'])
        ->and(queueProps($this, $w->lecturer, ['type' => 'gates'])['filters']['type']->value)->toBe('gates')
        ->and(collect(queueProps($this, $w->lecturer, ['type' => 'gates'])['classes'])->pluck('name')->all())->toBe(['3A']);
});

it('sends the week of a logbook with its text, hours and evidence, and links for the rest', function () {
    $w = queueWorld();
    $w->submittedActivity->evidences()->create(['logbook_id' => $w->submittedLogbook->id, 'type' => 'url', 'ref' => 'https://example.test/proof']);

    $items = collect(queueProps($this, $w->lecturer2, ['class' => $w->classGroup->id])['groups'][0]['teams'][0]['items']);
    // lecturer has reviewed this week already; lecturer2 has not.
    $week = json_decode(json_encode($items->first(fn ($i) => $i['type']->value === 'logbooks' && $i['id'] === $w->submittedLogbook->id)['week']), true);
    $activity = collect($week['days'])->flatMap(fn ($day) => $day['activities'])->sole();
    $others = $items->keyBy(fn ($i) => $i['type']->value);

    expect($activity['description'])->toBe('SecretActivityText')
        ->and((float) $activity['hours'])->toBe(3.0)
        ->and($activity['evidences'][0]['ref'])->toBe('https://example.test/proof')
        ->and($others['deliverables']['href'])->toBe(route('deliverables.show', $w->deliverable))
        ->and($others['gates']['href'])->toBe(route('milestones.show', $w->milestone));
});

it('shows the same numbers on the queue, the menu badge and the dashboard', function () {
    $w = queueWorld();

    $queue = queueProps($this, $w->lecturer);
    app()->forgetScopedInstances();
    $dashboard = $this->actingAs($w->lecturer)->get(route('dashboard'))->viewData('page')['props'];

    expect($queue['counts'])->toBe(['logbooks' => 2, 'deliverables' => 1, 'gates' => 1, 'total' => 4])
        ->and($queue['auth']['reviewCount'])->toBe(4)
        ->and($dashboard['auth']['reviewCount'])->toBe(4)
        ->and($dashboard['approver']['logbooksToVerify'])->toBe(2)
        ->and($dashboard['approver']['deliverablesUnderReview'])->toBe(1)
        ->and($dashboard['approver']['gatesToApprove'])->toBe(1);
});

it('keeps the lecturer in the filtered queue after a review', function () {
    $w = queueWorld();
    $queue = route('review.index', ['type' => 'logbooks', 'class' => $w->classGroup->id]);

    $this->actingAs($w->lecturer)->from($queue)
        ->post(route('logbooks.reviews.store', $w->submittedLogbook), ['version' => 1, 'decision' => 'request_revision', 'comment' => 'Too short'])
        ->assertRedirect($queue);

    expect($w->submittedLogbook->refresh()->status)->toBe(LogbookStatus::NeedsRevision);
});

it('takes a week out of the queue of the lecturer who reviewed it only', function () {
    $w = queueWorld();
    $before = queueProps($this, $w->lecturer2)['counts']['logbooks'];

    app()->forgetScopedInstances();
    $this->actingAs($w->lecturer)->post(route('logbooks.reviews.store', $w->submittedLogbook), ['version' => 1, 'decision' => 'approve']);

    expect(queueProps($this, $w->lecturer2)['counts']['logbooks'])->toBe($before)
        ->and(queueProps($this, $w->lecturer)['counts']['logbooks'])->toBe($before - 1);
});

it('pages by team and stays on an existing page', function () {
    $w = queueWorld();
    foreach (range(1, App\Services\ReviewQueue::TEAMS_PER_PAGE) as $number) {
        $team = Models\Team::factory()->create(['pbl_block_id' => $w->block->id, 'class_group_id' => $w->class3B->id, 'name' => sprintf('Z%02d', $number)]);
        Models\Logbook::factory()->submitted()->create(['team_id' => $team->id, 'milestone_id' => $w->milestone->id]);
    }

    $teams = fn (array $props) => collect($props['groups'])->flatMap(fn ($g) => $g['teams'])->pluck('name')->all();

    expect($teams(queueProps($this, $w->lecturer)))->toHaveCount(10)
        ->and($teams(queueProps($this, $w->lecturer, ['page' => 2])))->toBe(['Z09', 'Z10'])
        ->and($teams(queueProps($this, $w->lecturer, ['page' => 9])))->toBe(['Z09', 'Z10']);
});
