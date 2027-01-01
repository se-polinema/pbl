<?php

/*
 * What a user sees inside an allowed page, nested bindings, cross-scope input
 * and the `can` flags sent to the pages.
 */

use App\Enums\BlockStatus;
use App\Models;
use Inertia\Testing\AssertableInertia;

require_once __DIR__.'/world.php';

beforeEach(function () {
    Illuminate\Support\Facades\Notification::fake();
    config(['inertia.ssr.enabled' => false]);
});

/** @return array<string, mixed> Inertia props of the page as the user sees it. */
function propsFor($test, Models\User $user, string $url): array
{
    app()->forgetScopedInstances();
    $props = null;

    $test->actingAs($user)->get($url)->assertOk()->assertInertia(function (AssertableInertia $page) use (&$props) {
        $props = $page->toArray()['props'];
    });

    return $props;
}

it('lists only what is in the user\'s scope', function () {
    $w = authWorld();
    $names = fn (array $rows) => collect($rows)->pluck('name')->sort()->values()->all();
    $ids = fn (array $rows) => collect($rows)->pluck('id')->sort()->values()->all();

    expect($ids(propsFor($this, $w->lecturer, route('blocks.index'))['blocks']['data']))->toBe([$w->block->id])
        ->and($ids(propsFor($this, $w->outsider, route('blocks.index'))['blocks']['data']))->toBe([$w->blockB->id])
        ->and($ids(propsFor($this, $w->kaprodi, route('blocks.index'))['blocks']['data']))->toBe([$w->block->id])
        ->and($ids(propsFor($this, $w->otherKajur, route('blocks.index'))['blocks']['data']))->toBe([$w->blockB->id])
        ->and($ids(propsFor($this, $w->admin, route('blocks.index'))['blocks']['data']))->toHaveCount(2);

    // Approved projects of the block, plus the student's own proposal.
    expect($ids(propsFor($this, $w->student, route('projects.index'))['projects']['data']))
        ->toBe([$w->project->id, $w->ownProposal->id])
        ->and($ids(propsFor($this, $w->mate, route('projects.index'))['projects']['data']))->toBe([$w->project->id])
        ->and(propsFor($this, $w->outsider, route('projects.index'))['projects']['data'])->toBe([]);

    // Own team, plus forming open teams of the block.
    expect($names(propsFor($this, $w->student, route('teams.index'))['teams']['data']))->toBe(['Team T', 'Team U'])
        ->and($names(propsFor($this, $w->outsideLecturer, route('teams.index'))['teams']['data']))->toBe(['Team V']);

    $w->otherTeam->update(['status' => 'active']);
    expect($names(propsFor($this, $w->student, route('teams.index'))['teams']['data']))->toBe(['Team T']);
});

it('shows a student only names and project titles of other teams', function () {
    $w = authWorld();
    $w->otherTeam->update(['project_id' => $w->project->id]);

    $other = collect(propsFor($this, $w->student, route('teams.index'))['teams']['data'])->firstWhere('name', 'Team U');

    expect($other)->not->toHaveKey('leader')
        ->and(array_keys($other['project']))->toEqualCanonicalizing(['id', 'title']);
});

it('hides the enrollment list and other proposals of a block from students', function () {
    $w = authWorld();

    $block = propsFor($this, $w->mate, route('blocks.show', $w->block))['block'];

    expect($block)->not->toHaveKey('enrollments')
        ->and(collect($block['projects'])->pluck('id')->all())->toBe([$w->project->id])
        ->and(propsFor($this, $w->lecturer, route('blocks.show', $w->block))['block']['enrollments'])->toHaveCount(4);
});

it('shows a student only their own team on a milestone', function () {
    $w = authWorld();
    Models\MilestoneFeedback::factory()->create(['team_id' => $w->otherTeam->id, 'milestone_id' => $w->milestone->id, 'given_by_id' => $w->lecturer->id]);
    Models\MilestoneGate::factory()->create(['team_id' => $w->otherTeam->id, 'milestone_id' => $w->milestone->id]);

    $props = propsFor($this, $w->student, route('milestones.show', $w->milestone));

    expect(collect($props['teams'])->pluck('id')->all())->toBe([$w->team->id])
        ->and(collect($props['milestone']['feedbacks'])->pluck('team_id')->unique()->all())->toBe([$w->team->id])
        ->and(collect($props['milestone']['gates'])->pluck('team_id')->unique()->all())->toBe([$w->team->id])
        ->and($props['milestone']['pbl_block'])->not->toHaveKey('teams')
        ->and(array_keys($props['checklistProgress']))->toBe([$w->team->id]);
});

it('gives teammates the weekly logbook status but not the content', function () {
    $w = authWorld();

    $mates = propsFor($this, $w->mate, route('logbooks.index', ['team' => $w->team, 'week' => ($w->week)(3)]));
    $lecturer = propsFor($this, $w->lecturer, route('logbooks.index', ['team' => $w->team, 'member' => $w->student->id, 'week' => ($w->week)(3)]));

    expect(json_encode($mates))->not->toContain('SecretActivityText')->not->toContain('SecretReviewText')
        ->and(array_keys($mates['teammates'][0]['weeks'][0]))->toEqualCanonicalizing(['start', 'number', 'status', 'late'])
        ->and(json_encode($lecturer['week']))->toContain('SecretActivityText');
});

it('keeps grades from students until the block is completed', function () {
    $w = authWorld();
    Models\Assessment::factory()->create([
        'rubric_id' => $w->rubric->id, 'team_id' => $w->team->id,
        'evaluator_id' => $w->lecturer->id, 'deliverable_id' => $w->deliverable->id,
    ]);
    foreach ([$w->student, $w->mate] as $user) {
        Models\Contribution::factory()->create(['team_id' => $w->team->id, 'user_id' => $user->id, 'scope' => 'overall', 'milestone_id' => null]);
    }
    $url = route('deliverables.show', $w->deliverable);

    expect(propsFor($this, $w->student, $url)['deliverable']['assessments'])->toBe([])
        ->and(propsFor($this, $w->lecturer, $url)['deliverable']['assessments'])->toHaveCount(1)
        ->and(propsFor($this, $w->student, route('dashboard'))['student']['contribution'])->toBeNull();

    $w->block->update(['status' => BlockStatus::Completed]);

    $contributions = propsFor($this, $w->student, route('contributions.show', $w->team));

    expect(propsFor($this, $w->student, $url)['deliverable']['assessments'])->toHaveCount(1)
        ->and(collect($contributions['contributions'])->pluck('user_id')->all())->toBe([$w->student->id])
        ->and(collect($contributions['individualGrades'])->pluck('user_id')->all())->toBe([$w->student->id]);
});

it('gives students the defense verdict but never the panel', function () {
    $w = authWorld();
    $w->defense->update(['verdict' => 'pass']);
    Models\DefenseScore::factory()->create(['defense_id' => $w->defense->id, 'panelist_id' => $w->lecturer2->id, 'total_score' => 80]);
    $url = route('defense.show', [$w->team, $w->defenseMilestone]);

    $before = propsFor($this, $w->student, $url);

    expect($before['defense']['verdict'])->toBe('pass')
        ->and($before['defense'])->not->toHaveKey('panel_user_ids')
        ->and($before['defense']['scores'])->toBe([])
        ->and($before['averageScore'])->toBeNull();

    $w->block->update(['status' => BlockStatus::Completed]);
    $after = propsFor($this, $w->student, $url);

    expect($after['defense']['scores'])->toBe([])
        ->and((float) $after['averageScore'])->toBe(80.0)
        ->and(propsFor($this, $w->lecturer, $url)['defense']['scores'])->toHaveCount(1);
});

it('shows a lecturer only their own teaching evaluation results', function () {
    $w = authWorld();
    $w->obeReport->update(['eval_summary' => ['block_avg' => 4, 'block_count' => 1, 'lecturer_evals' => [
        ['lecturer_id' => $w->lecturer->id, 'name' => 'a', 'avg_score' => 4, 'count' => 1],
        ['lecturer_id' => $w->lecturer2->id, 'name' => 'b', 'avg_score' => 2, 'count' => 1],
    ]]]);

    foreach (['obe-reports.show' => 'report', 'reports.index' => 'obeReport'] as $route => $prop) {
        $own = propsFor($this, $w->lecturer, route($route, $w->block))[$prop];
        $all = propsFor($this, $w->kaprodi, route($route, $w->block))[$prop];

        expect(collect($own['eval_summary']['lecturer_evals'])->pluck('lecturer_id')->all())->toBe([$w->lecturer->id])
            ->and($all['eval_summary']['lecturer_evals'])->toHaveCount(2);
    }

    expect(propsFor($this, $w->lecturer, route('reports.index', $w->block))['block'])->not->toHaveKey('obe_report');
});

it('limits the moderation queue to the blocks the user curates', function () {
    $w = authWorld();

    expect(propsFor($this, $w->kaprodi, route('showcase.moderation'))['comments']['data'])->toHaveCount(1)
        ->and(propsFor($this, $w->otherKaprodi, route('showcase.moderation'))['comments']['data'])->toBe([]);
});

it('returns 404 for a child that does not belong to its parent', function () {
    $w = authWorld();
    $this->actingAs($w->student);

    $this->get(route('peer-assessments.index', [$w->team, $w->foreignMilestone]))->assertNotFound();
    $this->post(route('self-assessments.store', [$w->team, $w->foreignMilestone]))->assertNotFound();
    $this->actingAs($w->coordinator)->get(route('defense.show', [$w->team, $w->foreignMilestone]))->assertNotFound();
    $this->post(route('defense.schedule', [$w->team, $w->foreignMilestone]))->assertNotFound();
    $this->post(route('originality.poll', [$w->otherTeam, $w->check]))->assertNotFound();
    $this->delete(route('teams.members.remove', [$w->team, $w->otherStudent]))->assertNotFound();
    $this->actingAs($w->student)->get(route('tasks.index', ['team' => $w->team, 'milestone_id' => $w->foreignMilestone->id]))->assertNotFound();
});

it('rejects ids from outside the scope in the request body', function () {
    $w = authWorld();
    $foreignDeliverable = Models\Deliverable::factory()->create(['team_id' => $w->teamB->id, 'milestone_id' => $w->foreignMilestone->id]);

    // A rubric of another block cannot be used to grade.
    $this->actingAs($w->lecturer)
        ->post(route('assessments.store', $w->team), ['rubric_id' => $w->rubricB->id, 'deliverable_id' => $w->deliverable->id, 'scores' => ['c1' => 3]])
        ->assertForbidden();
    $this->post(route('assessments.store', $w->team), ['rubric_id' => $w->rubric->id, 'scores' => ['c1' => 3], 'deliverable_id' => $foreignDeliverable->id])
        ->assertSessionHasErrors('deliverable_id');
    $this->post(route('milestones.feedback.add', $w->milestone), ['team_id' => $w->teamB->id, 'content' => 'x'])
        ->assertNotFound();

    $this->actingAs($w->student)->post(route('originality.submit', $w->team), ['deliverable_id' => $foreignDeliverable->id])
        ->assertNotFound();

    // A team cannot be created on a project of another block.
    $foreignProject = Models\Project::factory()->create(['pbl_block_id' => $w->blockB->id]);
    $this->actingAs($w->freeStudent)
        ->post(route('teams.store'), ['block_id' => $w->block->id, 'name' => 'n', 'join_mode' => 'open', 'project_id' => $foreignProject->id])
        ->assertSessionHasErrors('project_id');

    // A student's consultation request must name a lecturer of the block.
    $this->actingAs($w->student)->post(route('consultations.store', $w->team), [
        'milestone_id' => $w->milestone->id, 'scheduled_at' => '2030-01-01', 'topic' => 't', 'lecturer_id' => $w->outsideLecturer->id,
    ])->assertSessionHasErrors('lecturer_id');

    expect(Models\Assessment::count())->toBe(0);
});

it('ignores a team id sent with a checklist toggle', function () {
    $w = authWorld();

    $this->actingAs($w->otherStudent)
        ->post(route('checklist-items.toggle', $w->checklistItem), ['team_id' => $w->team->id])
        ->assertRedirect();

    expect(Models\TeamChecklistCompletion::pluck('team_id')->all())->toBe([$w->otherTeam->id]);
});

it('requires and logs a reason to remove a member of an active team', function () {
    $w = authWorld();
    $w->team->update(['status' => 'active']);
    $url = route('teams.members.remove', [$w->team, $w->mate]);

    $this->actingAs($w->lecturer)->delete($url)->assertSessionHasErrors('reason');
    $this->delete($url, ['reason' => 'Left the program'])->assertSessionHasNoErrors();

    $log = Spatie\Activitylog\Models\Activity::where('description', 'team member removed')->sole();

    expect($log->causer_id)->toBe($w->lecturer->id)
        ->and($log->properties['reason'])->toBe('Left the program')
        ->and($log->properties['user_id'])->toBe($w->mate->id);
});

it('records who requested a consultation and who entered industry feedback', function () {
    $w = authWorld();

    $this->actingAs($w->student)->post(route('consultations.store', $w->team), [
        'milestone_id' => $w->milestone->id, 'scheduled_at' => '2030-01-01', 'topic' => 'requested', 'lecturer_id' => $w->lecturer->id,
    ])->assertSessionHasNoErrors();
    $this->actingAs($w->coordinator)->post(route('expo.industry-feedback', $w->team), [
        'organization' => 'PT', 'rating' => 4, 'entered_by_id' => $w->student->id,
    ])->assertSessionHasNoErrors();

    $consultation = Models\Consultation::where('topic', 'requested')->sole();

    expect($consultation->requested_by_id)->toBe($w->student->id)
        ->and($consultation->lecturer_id)->toBe($w->lecturer->id)
        ->and(Models\ExpoFeedback::sole()->entered_by_id)->toBe($w->coordinator->id);
});

it('requires sign-in to comment and hides private projects', function () {
    $w = authWorld();

    $this->post(route('showcase.comments.store', $w->project), ['body' => 'hi'])->assertRedirect(route('login'));
    $this->actingAs($w->student)->post(route('showcase.comments.store', $w->project), ['body' => 'hi'])->assertNotFound();
    $this->post(route('projects.follow', $w->project))->assertNotFound();

    expect(Models\ProjectComment::count())->toBe(1);
});

it('sends can flags that match the user', function (string $actor, array $expected) {
    $w = authWorld();
    $user = $w->{$actor};

    $can = [
        'team' => propsFor($this, $user, route('teams.show', $w->team))['can'],
        'block' => propsFor($this, $user, route('blocks.show', $w->block))['can'],
        'deliverable' => propsFor($this, $user, route('deliverables.show', $w->deliverable))['can'],
    ];
    // The logbook page opens for its author and the block's lecturers only (PRD-16).
    if (array_key_exists('logbook.record', $expected)) {
        $can['logbook'] = propsFor($this, $user, route('logbooks.index', $w->team))['can'];
    }

    foreach ($expected as $key => $value) {
        expect(data_get($can, $key))->toBe($value, "{$actor} {$key}");
    }
})->with([
    'student leader' => ['student', [
        'team.leave' => true, 'team.assignMember' => false, 'team.removeMember' => true, 'team.transferLeadership' => true,
        'block.enroll' => false, 'block.clone' => false, 'deliverable.review' => false, 'logbook.record' => true,
    ]],
    'block lecturer' => ['lecturer', [
        'team.leave' => false, 'team.assignMember' => true, 'team.removeMember' => true,
        'block.enroll' => false, 'deliverable.review' => true, 'logbook.record' => false,
    ]],
    'program coordinator' => ['coordinator', [
        'team.assignMember' => true, 'block.enroll' => true, 'block.clone' => true, 'deliverable.review' => false,
    ]],
    'kajur' => ['kajur', [
        'team.assignMember' => false, 'team.removeMember' => false, 'block.enroll' => false,
        'deliverable.review' => false,
    ]],
    'admin' => ['admin', [
        'team.assignMember' => true, 'block.enroll' => true, 'deliverable.review' => false,
    ]],
]);

it('says what may be done with a logbook week and shares the menu abilities', function () {
    $w = authWorld();
    $can = fn ($user) => propsFor($this, $user, route('logbooks.index', ['team' => $w->team, 'member' => $w->student->id, 'week' => ($w->week)(3)]))['can'];

    expect($can($w->lecturer))->toBe(['record' => false, 'review' => true, 'requestRevision' => true])
        ->and($can($w->student)['review'])->toBeFalse()
        ->and(propsFor($this, $w->admin, route('dashboard'))['auth']['can'])->toBe(['moderateShowcase' => true, 'viewAuditLog' => true, 'manageSettings' => true, 'manageStaff' => true, 'manageTerms' => true, 'manageClasses' => true, 'review' => false, 'approvals' => false, 'ownTeam' => false])
        ->and(propsFor($this, $w->lecturer, route('dashboard'))['auth']['can'])->toBe(['moderateShowcase' => false, 'viewAuditLog' => false, 'manageSettings' => false, 'manageStaff' => false, 'manageTerms' => false, 'manageClasses' => false, 'review' => true, 'approvals' => false, 'ownTeam' => false]);
});

it('keeps the named regressions closed', function () {
    $w = authWorld();
    $stranger = Models\User::factory()->create();

    $this->actingAs($w->student);
    $this->post(route('deliverables.accept', $w->deliverable))->assertForbidden();
    $this->post(route('logbooks.reviews.store', $w->submittedLogbook))->assertForbidden();
    $this->post(route('defense.verdict', $w->defense), ['verdict' => 'pass'])->assertForbidden();
    $this->post(route('defense.score', $w->defense))->assertForbidden();
    $this->post(route('rubrics.store', $w->block))->assertForbidden();
    $this->put(route('rubrics.update', $w->rubric))->assertForbidden();
    $this->get(route('assessments.show', $w->otherTeam))->assertForbidden();
    $this->get(route('contributions.show', $w->otherTeam))->assertForbidden();
    $this->get(route('audit-log.index'))->assertForbidden();

    $this->actingAs($stranger)->post(route('students.import.post', $w->block))->assertForbidden();
    $this->actingAs($w->outsideLecturer)->post(route('logbooks.reviews.store', $w->submittedLogbook))->assertForbidden();

    expect($w->deliverable->fresh()->status->value)->toBe('submitted')
        ->and($w->submittedLogbook->fresh()->status->value)->toBe('submitted');
});

it('knows the partner role', function () {
    authWorld();

    expect(Spatie\Permission\Models\Role::where('name', 'industry_partner')->exists())->toBeTrue();
});
