<?php

namespace App\Enums;

/** Whether an expected review of a submitted week was given in time (PRD-14, LOG-27b). */
enum ReviewState: string
{
    case Pending = 'pending';
    case ReviewedOnTime = 'reviewed_on_time';
    case ReviewedLate = 'reviewed_late';
    case Missed = 'missed';
}
