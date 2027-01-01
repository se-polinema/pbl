<?php

namespace App\Notifications;

use App\Models\LogbookReview;
use App\Enums\ReviewDecision;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Tells the student of a review of their week (LOG-33). */
class LogbookReviewed extends Notification
{
    use Queueable;

    public function __construct(public readonly LogbookReview $review) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(object $notifiable): string
    {
        return NotificationTypes::aliasFor(self::class);
    }

    public function toArray(object $notifiable): array
    {
        $week = $this->review->logbook?->week_start->format('d/m/Y');
        $who = $this->review->reviewer?->name;

        return [
            'message' => match ($this->review->decision) {
                ReviewDecision::Approve => "{$who} menyetujui logbook minggu {$week}.",
                ReviewDecision::RequestRevision => "{$who} meminta revisi logbook minggu {$week}.",
                null => "{$who} mengomentari logbook minggu {$week}.",
            },
            'logbook_id' => $this->review->logbook_id,
            'type' => NotificationTypes::aliasFor(self::class),
        ];
    }
}
