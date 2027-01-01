<?php

namespace App\Notifications;

use App\Models\Logbook;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Tells a lecturer who reviewed an earlier version that the week was submitted again (LOG-33). */
class LogbookResubmitted extends Notification
{
    use Queueable;

    public function __construct(public readonly Logbook $logbook) {}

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
        $week = $this->logbook->week_start?->format('d/m/Y');

        return [
            'message' => "{$this->logbook->user?->name} mengirim ulang logbook minggu {$week} (versi {$this->logbook->version}).",
            'logbook_id' => $this->logbook->id,
            'type' => NotificationTypes::aliasFor(self::class),
        ];
    }
}
