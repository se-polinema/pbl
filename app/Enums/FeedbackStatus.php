<?php

namespace App\Enums;

/** Values of milestone_feedbacks.status. */
enum FeedbackStatus: string
{
    case Open = 'open';
    case Acknowledged = 'acknowledged';
    case Resolved = 'resolved';
}
