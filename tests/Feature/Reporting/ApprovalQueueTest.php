<?php

/* The coordinator's one list of what needs a decision, its menu count and its dashboard figures. */

use App\Enums\BlockStatus;
use App\Enums\DefenseVerdict;
use App\Enums\MilestoneStatus;
use App\Enums\ProposalStatus;
use App\Models;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

require_once __DIR__.'/../Authorization/world.php';

beforeEach(function () {
    Notification::fake();
    config(['inertia.ssr.enabled' => false]);
    Carbon::setTestNow('2026-10-15 12:00:00');
});

afterEach(fn () => Carbon::setTestNow());

/**
 * Block A: one proposal waiting, Dedi without a team (Team T has room), one open
 * milestone that is past due, nothing else to do.
 */
function approvalWorld(): object
{
    $w = authWorld();

    foreach (['student' => 'Ana', 'mate' => 'Budi', 'otherStudent' => 'Citra', 'freeStudent' => 'Dedi'] as $key => $name) {
        $w->{$key}->update(['name' => $name]);
    }
    $w->team->update(['class_group_id' => $w->classGroup->id, 'max_members' => 5]);
    $w->otherTeam->update(['class_group_id' => $w->classGroup->id, 'max_members' => 1]);
    $w->milestone->update(['label' => 'Milestone 1', 'status' => MilestoneStatus::Open, 'due_date' => '2026-10-01', 'sort_order' => 1]);
    $w->defenseMilestone->update(['label' => 'Sidang', 'status' => MilestoneStatus::Upcoming, 'due_date' => '2026-12-01', 'sort_order' => 2]);
    $w->defense->update(['scheduled_at' => '2026-12-01 09:00:00', 'verdict' => null]);

    return $w;
}

function approvals($test, Models\User $user, array $query = []): array
{
    app()->forgetScopedInstances();

    return json_decode(json_encode(
        $test->actingAs($user)->get(route('approvals.index', $query))->assertOk()->viewData('page')['props'],
    ), true);
}

/** @return list<string> "type title" of the listed items */
function approvalRows(array $props): array
{
    return array_map(fn (array $item) => "{$item['type']} {$item['title']}", $props['items']);
}

it('lists what waits on the coordinator', function (string $actor) {
    $w = approvalWorld();

    $props = approvals($this, $w->{$actor});

    expect(approvalRows($props))->toBe([
        "proposals {$w->proposal->title}",
        'students Dedi',
        // Past due and open; the defense milestone opens once this one is past due.
        "milestones {$w->milestone->label}",
        "milestones {$w->defenseMilestone->label}",
    ]);
    expect($props['counts'])->toBe([
        'proposals' => 1, 'students' => 1, 'milestones' => 2, 'defenses' => 0, 'classes' => 0, 'verdicts' => 0, 'total' => 4,
    ]);
})->with(['coordinator', 'blockCoordinator']);

it('is only for those who coordinate', function (string $actor) {
    $w = approvalWorld();

    $this->actingAs($w->{$actor})->get(route('approvals.index'))->assertForbidden();
})->with(['admin', 'kaprodi', 'kajur', 'lecturer', 'student']);

it('covers only the coordinator\'s own blocks of the selected term', function () {
    $w = approvalWorld();

    expect(approvals($this, $w->otherCoordinator)['items'])->each->toMatchArray(['block' => ['id' => $w->blockB->id, 'name' => $w->blockB->name]]);

    $other = Models\AcademicTerm::factory()->create(['start_date' => '2026-02-01']);
    $this->actingAs($w->coordinator)->post(route('semester.update'), ['term_id' => $other->id]);

    expect(approvals($this, $w->coordinator)['items'])->toBe([]);
});

it('drops a proposal once it is approved, rejected or sent back', function (string $route, ProposalStatus $status) {
    $w = approvalWorld();

    $this->actingAs($w->coordinator)->post(route($route, $w->proposal), ['reviewer_notes' => 'Catatan'])
        ->assertSessionHasNoErrors()->assertRedirect();

    expect($w->proposal->fresh())->status->toBe($status)->reviewer_notes->toBe('Catatan')
        ->and(approvals($this, $w->coordinator)['counts']['proposals'])->toBe(0);
})->with([
    ['proposals.approve', ProposalStatus::Approved],
    ['proposals.reject', ProposalStatus::Rejected],
    ['proposals.revision', ProposalStatus::RevisionRequested],
]);

it('needs a note to send a proposal back', function () {
    $w = approvalWorld();

    $this->actingAs($w->coordinator)->post(route('proposals.revision', $w->proposal))->assertSessionHasErrors('reviewer_notes');
});

it('offers a student without a team the teams of their class with room, until placed', function () {
    $w = approvalWorld();

    $student = collect(approvals($this, $w->coordinator, ['type' => 'students'])['items'])->sole();

    // Team U is full.
    expect($student['teams'])->toBe([['value' => $w->team->id, 'label' => 'Team T (2/5)']]);

    $this->actingAs($w->coordinator)->post(route('teams.members.assign', $w->team), ['user_id' => $student['userId']])
        ->assertSessionHasNoErrors();

    expect(approvals($this, $w->coordinator)['counts']['students'])->toBe(0);
});

it('asks for a milestone to be closed only when its gates allow it', function () {
    $w = approvalWorld();

    $items = fn () => collect(approvals($this, $w->coordinator, ['type' => 'milestones'])['items'])->keyBy('milestoneId');

    expect($items()[$w->milestone->id])->toMatchArray(['action' => 'close', 'unapproved' => 2])
        ->and($items()[$w->defenseMilestone->id])->toMatchArray(['action' => 'open']);

    $this->actingAs($w->coordinator)->post(route('milestones.open', $w->defenseMilestone))->assertSessionHasNoErrors();
    expect($items()->keys()->all())->toBe([$w->milestone->id]);

    $w->gate->update(['status' => 'approved']);
    Models\MilestoneGate::factory()->create(['team_id' => $w->otherTeam->id, 'milestone_id' => $w->milestone->id, 'status' => 'approved']);
    expect($items()[$w->milestone->id]['unapproved'])->toBe(0);

    $this->actingAs($w->coordinator)->post(route('milestones.close', $w->milestone))->assertSessionHasNoErrors();
    expect($items()->keys()->all())->toBe([]);
});

it('does not ask to open a milestone whose time has not come, or in a block being set up', function () {
    $w = approvalWorld();

    $w->milestone->update(['due_date' => '2026-11-01']);
    expect(approvals($this, $w->coordinator)['counts']['milestones'])->toBe(0);

    $w->milestone->update(['due_date' => '2026-10-01']);
    $w->block->update(['status' => BlockStatus::Setup]);
    expect(approvals($this, $w->coordinator)['counts'])->toMatchArray(['milestones' => 0, 'students' => 0]);
});

it('lists teams whose open defense has no schedule, then defenses that still lack a verdict', function () {
    $w = approvalWorld();
    $w->defenseMilestone->update(['status' => MilestoneStatus::Open]);

    // Team T has a defense; Team U has none.
    $item = collect(approvals($this, $w->coordinator, ['type' => 'defenses'])['items'])->sole();
    expect($item['title'])->toBe('Team U')
        ->and($item['href'])->toBe(route('defense.show', [$w->otherTeam, $w->defenseMilestone]));

    Models\Defense::factory()->create(['team_id' => $w->otherTeam->id, 'milestone_id' => $w->defenseMilestone->id, 'scheduled_at' => '2026-12-02']);
    expect(approvals($this, $w->coordinator)['counts'])->toMatchArray(['defenses' => 0, 'verdicts' => 0]);

    $w->defense->update(['scheduled_at' => '2026-10-10 09:00:00']);
    expect(approvals($this, $w->coordinator)['counts']['verdicts'])->toBe(1);

    $w->defense->update(['verdict' => DefenseVerdict::Pass]);
    expect(approvals($this, $w->coordinator)['counts']['verdicts'])->toBe(0);
});

it('lists the classes that no lecturer covers', function () {
    $w = approvalWorld();
    // Without a coordinator lecturer, and with every assignment limited to another class.
    $w->block->blockLecturers()->where('is_coordinator', true)->delete();
    foreach ($w->block->blockLecturers as $assignment) {
        $assignment->classGroups()->sync([$w->emptyClassGroup->id]);
    }

    $item = collect(approvals($this, $w->coordinator, ['type' => 'classes'])['items'])->sole();
    expect($item['title'])->toBe('3A')->and($item['href'])->toBe(route('blocks.show', $w->block));

    $w->block->blockLecturers()->first()->classGroups()->sync([$w->classGroup->id]);
    expect(approvals($this, $w->coordinator)['counts']['classes'])->toBe(0);
});

it('filters by type and class in the address', function () {
    $w = approvalWorld();

    expect(approvalRows(approvals($this, $w->coordinator, ['type' => 'students'])))->toBe(['students Dedi'])
        ->and(approvals($this, $w->coordinator, ['class' => $w->classGroup->id])['items'])->toHaveCount(2)
        ->and(approvals($this, $w->coordinator)['classes'])->toBe([['id' => $w->classGroup->id, 'name' => '3A']])
        ->and(approvals($this, $w->coordinator, ['type' => 'nonsense'])['items'])->toHaveCount(4);

    $this->actingAs($w->coordinator)->get(route('approvals.index', ['class' => 'x']))->assertNotFound();
});

it('gives the menu and the dashboard the counts of the list', function () {
    $w = approvalWorld();

    app()->forgetScopedInstances();
    $props = $this->actingAs($w->coordinator)->get(route('dashboard'))->viewData('page')['props'];
    $list = approvals($this, $w->coordinator);

    expect($list['auth']['approvalCount'])->toBe($list['counts']['total'])
        ->and($props['auth']['can']['approvals'])->toBeTrue()
        // Without its name in the browser's route list the menu cannot be drawn.
        ->and(array_keys($props['ziggy']['routes']))->toContain('approvals.index', 'proposals.revision')
        ->and($props['approver']['approvals'])->toBe($list['counts'])
        ->and($props['approver']['pendingActions'])->toBe($list['counts']['total'])
        ->and($props['approver']['proposalsToReview'])->toBe($list['counts']['proposals']);
});

it('does not run more queries for more items', function () {
    $w = approvalWorld();
    $count = function () use ($w) {
        request()->attributes->replace();
        DB::flushQueryLog();
        DB::enableQueryLog();
        app(App\Services\ApprovalQueue::class)->items($w->coordinator);
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };
    $count(); // Loads the viewer's roles once.
    $before = $count();

    foreach (range(1, 6) as $i) {
        $student = Models\User::factory()->create();
        $student->assignRole('student');
        enroll($w->block, $student, $i % 2 ? '3A' : '3C');
        $team = Models\Team::factory()->create(['pbl_block_id' => $w->block->id]);
        $project = Models\Project::factory()->create(['pbl_block_id' => $w->block->id]);
        Models\ProjectProposal::factory()->create(['project_id' => $project->id, 'proposer_id' => $student->id, 'status' => 'submitted']);
        Models\Defense::factory()->create(['team_id' => $team->id, 'milestone_id' => $w->defenseMilestone->id, 'scheduled_at' => '2026-10-01']);
    }

    expect($count())->toBe($before);
});

it('names a student who has no name yet by their NIM', function () {
    $w = approvalWorld();
    $w->freeStudent->forceFill(['name' => '', 'nim' => '2241720001'])->save();

    expect(approvalRows(approvals($this, $w->coordinator, ['type' => 'students'])))->toBe(['students 2241720001']);
});
