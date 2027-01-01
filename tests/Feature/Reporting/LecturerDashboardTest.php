<?php

/* The figures of the lecturer's dashboard agree with the Review queue and with their classes. */

require_once __DIR__.'/../Authorization/world.php';

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
});

function lecturerDashboard($test, $user): array
{
    app()->forgetScopedInstances();

    return $test->actingAs($user)->get(route('dashboard'))->assertOk()->viewData('page')['props'];
}

it('counts as pending actions exactly what the review queue badge counts', function () {
    $w = authWorld();

    // The submitted proposal of the block is not the lecturer's to decide.
    $props = lecturerDashboard($this, $w->lecturer);

    expect($props['auth']['reviewCount'])->toBeGreaterThan(0)
        ->and($props['approver']['pendingActions'])->toBe($props['auth']['reviewCount'])
        ->and($props['approver']['proposalsToReview'])->toBe(0);
});

it('counts the teams of the lecturer\'s classes, not of the whole block', function () {
    $w = authWorld();
    $w->team->update(['class_group_id' => $w->classGroup->id]);
    $w->otherTeam->update(['class_group_id' => $w->classGroup->id]);

    expect(lecturerDashboard($this, $w->lecturer)['approver']['teamsCount'])->toBe(2);

    $w->block->blockLecturers()->where('user_id', $w->lecturer->id)->firstOrFail()
        ->classGroups()->sync([$w->emptyClassGroup->id]);

    expect(lecturerDashboard($this, $w->lecturer)['approver']['teamsCount'])->toBe(0);
});
