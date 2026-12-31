<?php

namespace App\Notifications;

use App\Models\Logbook;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LogbookVerified extends Notification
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
        return [
            'message'    => "Logbook minggu {$this->logbook->week} telah diverifikasi.",
            'logbook_id' => $this->logbook->id,
            'type'       => NotificationTypes::aliasFor(self::class),
        ];
    }
}
