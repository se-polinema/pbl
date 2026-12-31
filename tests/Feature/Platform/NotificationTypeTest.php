<?php

use App\Models\Consultation;
use App\Models\Logbook;
use App\Models\User;
use App\Notifications\ConsultationScheduled;
use App\Notifications\LogbookVerified;
use App\Notifications\NotificationTypes;

it('stores a stable type alias that resolves back to the notification class', function (string $class, string $model, string $alias) {
    $user = User::factory()->create();
    $subject = new $model;
    $subject->forceFill(['id' => 1, 'week' => 1, 'topic' => 'Review']);

    $user->notify(new $class($subject));

    $stored = $user->notifications()->first();

    expect($stored->type)->toBe($alias)
        ->and(NotificationTypes::classFor($stored->type))->toBe($class);
})->with([
    'logbook verified'       => [LogbookVerified::class, Logbook::class, 'logbook_verified'],
    'consultation scheduled' => [ConsultationScheduled::class, Consultation::class, 'consultation_scheduled'],
]);
