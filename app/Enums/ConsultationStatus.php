<?php

namespace App\Enums;

/** Values of consultations.status. */
enum ConsultationStatus: string
{
    case Scheduled = 'scheduled';
    case Held = 'held';
    case Cancelled = 'cancelled';
}
