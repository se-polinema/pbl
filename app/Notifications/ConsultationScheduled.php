<?php

namespace App\Notifications;

use App\Models\Consultation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ConsultationScheduled extends Notification
{
    use Queueable;

    public function __construct(public readonly Consultation $consultation) {}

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
            'message'         => "Bimbingan dijadwalkan: {$this->consultation->topic}",
            'consultation_id' => $this->consultation->id,
            'type'            => NotificationTypes::aliasFor(self::class),
        ];
    }
}
