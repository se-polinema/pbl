<?php

use App\Models\Consultation;
use App\Models\Logbook;
use App\Models\ProjectProposal;
use App\Models\User;
use App\Notifications\ConsultationScheduled;
use App\Models\LogbookReview;
use App\Notifications\LogbookResubmitted;
use App\Notifications\LogbookReviewed;
use App\Notifications\NotificationTypes;
use App\Notifications\ProposalDecided;

it('stores a stable type alias that resolves back to the notification class', function (string $class, string $model, string $alias) {
    $user = User::factory()->create();
    $subject = new $model;
    $subject->forceFill(['id' => 1, 'week' => 1, 'topic' => 'Review', 'title' => 'T', 'project_id' => 1]);

    $user->notify(new $class($subject));

    $stored = $user->notifications()->first();

    expect($stored->type)->toBe($alias)
        ->and(NotificationTypes::classFor($stored->type))->toBe($class);
})->with([
    'logbook reviewed'       => [LogbookReviewed::class, LogbookReview::class, 'logbook_reviewed'],
    'logbook resubmitted'    => [LogbookResubmitted::class, Logbook::class, 'logbook_resubmitted'],
    'proposal decided'       => [ProposalDecided::class, ProjectProposal::class, 'proposal_decided'],
    'consultation scheduled' => [ConsultationScheduled::class, Consultation::class, 'consultation_scheduled'],
]);
