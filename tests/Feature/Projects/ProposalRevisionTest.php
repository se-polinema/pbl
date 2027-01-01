<?php

/* A proposal sent back for revision: its proposer edits and resubmits it (D73). */

use App\Enums\ProposalStatus;
use App\Models;
use Illuminate\Support\Facades\Notification;

require_once __DIR__.'/../Authorization/world.php';

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
    $this->w = authWorld();
});

function sendProposalBack($test, string $note = 'Narrow the users'): void
{
    app()->forgetScopedInstances();
    $test->actingAs($test->w->coordinator)
        ->post(route('proposals.revision', $test->w->proposal), ['reviewer_notes' => $note])
        ->assertSessionHasNoErrors();
}

function revisedData(array $over = []): array
{
    return $over + [
        'title' => 'Revised title', 'description' => 'New description', 'type' => 'industry', 'sharing_mode' => 'shared',
        'max_team_size' => 4, 'max_teams' => 2, 'problem_statement' => 'Problem', 'expected_outcome' => 'Outcome',
        'industry_partner' => 'PT Contoh', 'mentor_name' => 'Mentor', 'mentor_contact' => 'mentor@example.test',
    ];
}

function revisionAs($test, Models\User $user, string $method, string $url, array $data = [])
{
    app()->forgetScopedInstances();

    return $test->actingAs($user)->call($method, $url, $data);
}

function revisionProps($test, Models\User $user, string $url): array
{
    return json_decode(json_encode(revisionAs($test, $user, 'GET', $url)->assertOk()->viewData('page')['props']), true);
}

it('tells the proposer about the decision, with a link to act on it', function (string $route, string $target) {
    revisionAs($this, $this->w->coordinator, 'POST', route($route, $this->w->proposal), ['reviewer_notes' => 'Catatan']);

    $stored = $this->w->student->notifications()->sole();

    expect($stored->type)->toBe('proposal_decided')
        ->and($stored->data['message'])->toContain($this->w->proposal->title)
        ->and($stored->data['href'])->toBe(route($target, $this->w->ownProposal, false));
})->with([
    ['proposals.revision', 'projects.revise'],
    ['proposals.approve', 'projects.show'],
    ['proposals.reject', 'projects.show'],
]);

it('shows the proposer the note and the fields to edit', function () {
    sendProposalBack($this);

    $props = revisionProps($this, $this->w->student, route('projects.revise', $this->w->ownProposal));

    expect($props['note'])->toBe('Narrow the users')
        ->and($props['values']['title'])->toBe($this->w->proposal->title)
        ->and($props['values'])->toHaveKeys(['description', 'type', 'sharing_mode', 'max_team_size', 'max_teams', 'problem_statement']);
});

it('submits the edited proposal again and keeps what was asked for', function () {
    sendProposalBack($this);

    revisionAs($this, $this->w->student, 'PUT', route('projects.resubmit', $this->w->ownProposal), revisedData(['pbl_block_id' => $this->w->blockB->id]))
        ->assertSessionHasNoErrors()->assertRedirect(route('projects.show', $this->w->ownProposal));

    expect($this->w->proposal->fresh())
        ->status->toBe(ProposalStatus::Submitted)
        ->title->toBe('Revised title')
        ->industry_partner->toBe('PT Contoh')
        ->reviewer_notes->toBeNull()
        ->and($this->w->proposal->fresh()->metadata['revisions'][0]['notes'])->toBe('Narrow the users')
        ->and($this->w->ownProposal->fresh())
        ->title->toBe('Revised title')
        ->max_team_size->toBe(4)
        ->pbl_block_id->toBe($this->w->block->id);

    $item = collect(revisionProps($this, $this->w->coordinator, route('approvals.index', ['type' => 'proposals']))['items'])->sole();
    expect($item['title'])->toBe('Revised title')->and($item['asked'])->toBe(['Narrow the users']);

    // Still there after approval, for the reviewer and the proposer only.
    revisionAs($this, $this->w->coordinator, 'POST', route('proposals.approve', $this->w->proposal));

    foreach (['coordinator', 'student'] as $actor) {
        $props = revisionProps($this, $this->w->{$actor}, route('projects.show', $this->w->ownProposal));
        expect(array_column($props['revisions'], 'notes'))->toBe(['Narrow the users']);
    }

    $mate = revisionProps($this, $this->w->mate, route('projects.show', $this->w->ownProposal));
    expect($mate['revisions'])->toBe([])->and($mate['project']['latest_proposal'])->not->toHaveKey('metadata');
});

it('validates like a new proposal', function () {
    sendProposalBack($this);

    revisionAs($this, $this->w->student, 'PUT', route('projects.resubmit', $this->w->ownProposal), ['max_team_size' => 30])
        ->assertSessionHasErrors(['title', 'type', 'sharing_mode', 'max_team_size']);

    expect($this->w->proposal->fresh()->status)->toBe(ProposalStatus::RevisionRequested);
});

it('lets nobody but the proposer edit', function (string $actor) {
    sendProposalBack($this);

    revisionAs($this, $this->w->{$actor}, 'GET', route('projects.revise', $this->w->ownProposal))->assertForbidden();
    revisionAs($this, $this->w->{$actor}, 'PUT', route('projects.resubmit', $this->w->ownProposal), revisedData())->assertForbidden();
})->with(['admin', 'coordinator', 'blockCoordinator', 'lecturer', 'kaprodi', 'mate', 'outsider']);

it('edits no proposal in another status', function (ProposalStatus $status) {
    $this->w->proposal->update(['status' => $status]);

    revisionAs($this, $this->w->student, 'GET', route('projects.revise', $this->w->ownProposal))->assertForbidden();
    revisionAs($this, $this->w->student, 'PUT', route('projects.resubmit', $this->w->ownProposal), revisedData())->assertForbidden();
})->with([
    ProposalStatus::Draft, ProposalStatus::Submitted, ProposalStatus::UnderReview,
    ProposalStatus::Approved, ProposalStatus::Rejected,
]);

it('lets a lecturer proposer resubmit too', function () {
    $this->w->proposal->update(['proposer_id' => $this->w->lecturer->id]);
    sendProposalBack($this);

    revisionAs($this, $this->w->lecturer, 'PUT', route('projects.resubmit', $this->w->ownProposal), revisedData())
        ->assertSessionHasNoErrors();

    expect($this->w->proposal->fresh()->status)->toBe(ProposalStatus::Submitted);
});

it('leads the proposer there from the dashboard and the project list', function () {
    Notification::fake();
    sendProposalBack($this);

    $dashboard = revisionProps($this, $this->w->student, route('dashboard'));
    expect($dashboard['proposalsToRevise'])->toBe([['projectId' => $this->w->ownProposal->id, 'title' => $this->w->proposal->title]])
        ->and(revisionProps($this, $this->w->mate, route('dashboard'))['proposalsToRevise'])->toBe([]);

    $list = collect(revisionProps($this, $this->w->student, route('projects.index'))['projects']['data'])->keyBy('id');
    expect($list[$this->w->ownProposal->id]['can']['revise'])->toBeTrue()
        ->and($list[$this->w->project->id]['can']['revise'])->toBeFalse();

    expect(revisionProps($this, $this->w->student, route('projects.show', $this->w->ownProposal))['can']['revise'])->toBeTrue();
});
