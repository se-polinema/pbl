<?php

namespace App\Enums;

/** Values of defenses.status. */
enum DefenseStatus: string
{
    case Scheduled = 'scheduled';
    case InProgress = 'in_progress';
    case Completed = 'completed';
}
