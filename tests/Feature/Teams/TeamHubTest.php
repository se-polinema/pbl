<?php

/*
 * The team's tabs: each one is offered only when its page would open, and the
 * overview offers pickers whose choices the actions accept.
 */

use App\Enums\BlockStatus;
use App\Enums\ProjectSharingMode;
use App\Models;
use Illuminate\Support\Facades\Gate;

require_once __DIR__.'/../Authorization/world.php';

beforeEach(function () {
    Illuminate\Support\Facades\Notification::fake();
    config(['inertia.ssr.enabled' => false]);
});

function pageProps($test, Models\User $user, string $url): array
{
    app()->forgetScopedInstances();

    return $test->actingAs($user)->get($url)->assertOk()->viewData('page')['props'];
}

it('offers each tab and sub page exactly when it opens', function (bool $released) {
    $w = authWorld();
    if ($released) {
        $w->block->update(['status' => BlockStatus::Completed]);
    }
    $w->block->blockLecturers()->where('user_id', $w->lecturer->id)->firstOrFail()->classGroups()->sync([$w->emptyClassGroup->id]);
    $w->team->update(['class_group_id' => $w->classGroup->id]);

    // Every page a tab may lead to.
    $pages = [
        'teams.show', 'logbooks.index', 'tasks.index', 'milestones.index', 'deliverables.index', 'originality.show',
        'consultations.index', 'assessments.show', 'assessments.attainments', 'contributions.show',
    ];

    foreach (['student', 'mate', 'lecturer', 'lecturer2', 'coordinator', 'kaprodi', 'kajur', 'admin'] as $actor) {
        $opens = collect($pages)
            ->filter(fn ($page) => requestAs($this, $w->{$actor}, 'GET', route($page, $w->team))->status() === 200)
            ->map(fn ($page) => route($page, $w->team))->values()->all();

        $tabs = pageProps($this, $w->{$actor}, route('teams.show', $w->team))['hub']['tabs'];
        $offered = collect($tabs)->flatMap(fn ($tab) => collect($tab['pages'])->pluck('href'))->all();

        expect($offered)->toEqualCanonicalizing($opens, $actor)
            ->and(collect($tabs)->every(fn ($tab) => $tab['href'] === $tab['pages'][0]['href']))->toBeTrue();
    }
})->with(['running block' => false, 'released grades' => true]);

it('gives no logbook tab to those who may not read logbooks', function () {
    $w = authWorld();

    foreach (['coordinator', 'kaprodi', 'kajur'] as $actor) {
        expect(collect(pageProps($this, $w->{$actor}, route('teams.show', $w->team))['hub']['tabs'])->pluck('key'))->not->toContain('logbook');
    }
});

it('puts the team header and tabs on every team page', function () {
    $w = authWorld();
    $w->team->update(['class_group_id' => $w->classGroup->id]);

    foreach ([
        'logbooks.index' => 'logbook', 'tasks.index' => 'tasks', 'milestones.index' => 'milestones',
        'deliverables.index' => 'deliverables', 'originality.show' => 'deliverables',
        'consultations.index' => 'consultations', 'teams.show' => 'overview',
    ] as $route => $tab) {
        $props = pageProps($this, $w->student, route($route, $w->team));

        expect($props['hub']['tab'])->toBe($tab, $route)
            ->and($props['hub']['team'])->toMatchArray(['name' => 'Team T', 'class' => '3A', 'project' => $w->project->title]);
    }

    expect(pageProps($this, $w->student, route('deliverables.show', $w->deliverable))['hub']['tab'])->toBe('deliverables');
});

it('lists the milestones with only the links the viewer may follow', function () {
    $w = authWorld();

    $links = fn (Models\User $user) => collect(pageProps($this, $user, route('milestones.index', $w->team))['milestones'])
        ->mapWithKeys(fn ($m) => [$m['id'] => array_keys(array_filter($m['links']))]);

    expect($links($w->student)[$w->milestone->id])->toBe(['milestone', 'peer'])
        ->and($links($w->student)[$w->defenseMilestone->id])->toBe(['milestone', 'peer', 'defense', 'expo'])
        ->and($links($w->lecturer)[$w->defenseMilestone->id])->toBe(['milestone', 'defense', 'expo'])
        ->and($links($w->lecturer)->keys()->all())->not->toContain($w->foreignMilestone->id);
});

it('offers students without a team of the same class to add, and the choice is accepted', function () {
    $w = authWorld();
    $w->team->update(['class_group_id' => $w->classGroup->id]);
    $otherClass = Models\ClassGroup::factory()->create(['study_program_id' => $w->programA->id, 'academic_term_id' => $w->term->id]);
    $stranger = Models\User::factory()->create();
    $stranger->assignRole('student');
    enroll($w->block, $stranger, $otherClass->name);

    $candidates = pageProps($this, $w->lecturer, route('teams.show', $w->team))['candidates'];

    expect(collect($candidates)->pluck('value')->all())->toBe([$w->freeStudent->id]);

    $this->actingAs($w->lecturer)->post(route('teams.members.assign', $w->team), ['user_id' => $candidates[0]['value']])
        ->assertSessionHasNoErrors();
    expect($w->team->members()->where('user_id', $w->freeStudent->id)->exists())->toBeTrue()
        ->and(pageProps($this, $w->student, route('teams.show', $w->team))['candidates'])->toBe([]);
});

it('offers only approved projects with room, and the choice is accepted', function () {
    $w = authWorld();
    $taken = Models\Project::factory()->create(['pbl_block_id' => $w->block->id, 'status' => 'approved', 'sharing_mode' => ProjectSharingMode::Exclusive]);
    $w->otherTeam->update(['project_id' => $taken->id]);
    $free = Models\Project::factory()->create(['pbl_block_id' => $w->block->id, 'status' => 'approved', 'sharing_mode' => ProjectSharingMode::Exclusive]);
    $w->team->update(['project_id' => null]);

    $projects = pageProps($this, $w->student, route('teams.show', $w->team))['projects'];

    expect(collect($projects)->pluck('value')->all())->toContain($free->id)
        ->not->toContain($taken->id, $w->ownProposal->id);

    $this->actingAs($w->student)->post(route('teams.project.assign', $w->team), ['project_id' => $free->id])->assertSessionHasNoErrors();
    expect($w->team->refresh()->project_id)->toBe($free->id);
});

it('explains which days are missing instead of failing to submit a week', function () {
    $w = authWorld();

    $this->actingAs($w->student)->post(route('logbooks.submit', $w->draftLogbook))->assertSessionHasErrors('logbook');
});

it('shows the author what a lecturer asked to revise', function () {
    $w = authWorld();
    $this->actingAs($w->lecturer)->post(route('logbooks.reviews.store', $w->submittedLogbook), [
        'version' => 1, 'decision' => 'request_revision', 'comment' => 'Say what you built',
    ])->assertSessionHasNoErrors();

    $week = pageProps($this, $w->student, route('logbooks.index', ['team' => $w->team, 'week' => ($w->week)(3)]))['week'];

    expect($week['status'])->toBe('needs_revision')
        ->and(collect($week['reviews'])->pluck('comment'))->toContain('Say what you built');
});
