<?php

/* The student's menu opens their own team's pages without choosing a team. */

require_once __DIR__.'/../Authorization/world.php';

beforeEach(fn () => config(['inertia.ssr.enabled' => false]));

it('takes a student to the logbook, tasks and page of their team', function () {
    $w = authWorld();

    foreach (['my.logbook' => 'logbooks.index', 'my.tasks' => 'tasks.index', 'my.team' => 'teams.show'] as $shortcut => $page) {
        $this->actingAs($w->student)->get(route($shortcut))->assertRedirect(route($page, $w->team));
    }
});

it('explains and points to the team list when there is no team', function () {
    $w = authWorld();

    foreach (['my.logbook', 'my.tasks', 'my.team'] as $shortcut) {
        $this->actingAs($w->freeStudent)->get(route($shortcut))->assertOk()
            ->assertInertia(fn ($page) => $page->component('My/NoTeam'));
    }
});

it('tells the menu who has a queue and who has a team of their own', function () {
    $w = authWorld();

    $can = function ($user) {
        app()->forgetScopedInstances();

        return $this->actingAs($user)->get(route('dashboard'))->viewData('page')['props']['auth']['can'];
    };

    expect($can($w->student))->toMatchArray(['ownTeam' => true, 'review' => false])
        ->and($can($w->lecturer))->toMatchArray(['ownTeam' => false, 'review' => true])
        ->and($can($w->kaprodi))->toMatchArray(['ownTeam' => false, 'review' => false]);
});
