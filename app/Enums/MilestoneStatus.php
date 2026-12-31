<?php

namespace App\Enums;

/** Values of milestones.status. */
enum MilestoneStatus: string
{
    case Upcoming = 'upcoming';
    case Open = 'open';
    case Closed = 'closed';
}
