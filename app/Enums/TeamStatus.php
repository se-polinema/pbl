<?php

namespace App\Enums;

/** Values of teams.status. */
enum TeamStatus: string
{
    case Forming = 'forming';
    case Active = 'active';
    case Completed = 'completed';
}
