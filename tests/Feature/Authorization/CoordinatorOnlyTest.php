<?php

/*
 * Blocks and project approval belong to the coordinator. The matrix refuses the
 * requests; this covers what the heads are offered and what they are asked to do.
 */

use App\Models;
use Illuminate\Support\Facades\Notification;

require_once __DIR__.'/world.php';

beforeEach(function () {
    Notification::fake();
    config(['inertia.ssr.enabled' => false]);
});

function headPageProps($test, Models\User $user, string $url): array
{
    app()->forgetScopedInstances();

    return $test->actingAs($user)->get($url)->assertOk()->viewData('page')['props'];
}

it('offers the kaprodi none of the removed actions', function () {
    $w = authWorld();

    expect(headPageProps($this, $w->kaprodi, route('blocks.index'))['can']['create'])->toBeFalse()
        ->and(headPageProps($this, $w->kaprodi, route('blocks.show', $w->block))['can'])
        ->toMatchArray(['enroll' => false, 'assignClasses' => false, 'import' => false, 'clone' => false])
        ->and(headPageProps($this, $w->kaprodi, route('projects.show', $w->ownProposal))['can']['review'])->toBeFalse();
});

it('leaves a proposal undecided when a head posts a decision', function (string $actor, string $route) {
    $w = authWorld();

    $this->actingAs($w->{$actor})->post(route($route, $w->proposal), ['reviewer_notes' => 'x'])->assertForbidden();

    expect($w->proposal->fresh()->status->value)->toBe('submitted');
})->with(['kaprodi', 'kajur'])->with(['proposals.approve', 'proposals.reject']);

it('asks only those who decide proposals to review them', function (string $actor, int $count) {
    $w = authWorld();

    expect(headPageProps($this, $w->{$actor}, route('dashboard'))['approver']['proposalsToReview'])->toBe($count);
})->with([['coordinator', 1], ['blockCoordinator', 1], ['kaprodi', 0], ['kajur', 0], ['lecturer', 0]]);
