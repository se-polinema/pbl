<?php

/* A proposal is decided only while it waits for a decision. */

use App\Enums\ProposalStatus;
use App\Services\ProposalService;
use Illuminate\Support\Facades\Notification;

require_once __DIR__.'/../Authorization/world.php';

beforeEach(function () {
    Notification::fake();
    config(['inertia.ssr.enabled' => false]);
    $this->w = authWorld();
});

it('refuses a direct decision on a proposal that does not wait for one', function (ProposalStatus $status, string $route) {
    $this->w->proposal->update(['status' => $status]);
    $project = $this->w->ownProposal->fresh()->status;

    $this->actingAs($this->w->coordinator)
        ->post(route($route, $this->w->proposal), ['reviewer_notes' => 'Catatan'])
        ->assertSessionHasErrors('proposal');

    expect($this->w->proposal->fresh()->status)->toBe($status)
        ->and($this->w->ownProposal->fresh()->status)->toBe($project);

    Notification::assertNothingSent();
})->with([ProposalStatus::RevisionRequested, ProposalStatus::Approved, ProposalStatus::Rejected, ProposalStatus::Draft])
    ->with(['proposals.approve', 'proposals.reject', 'proposals.revision']);

it('decides a proposal under review', function () {
    $this->w->proposal->update(['status' => ProposalStatus::UnderReview]);

    app(ProposalService::class)->approve($this->w->proposal, $this->w->coordinator);

    expect($this->w->proposal->fresh()->status)->toBe(ProposalStatus::Approved);
});
