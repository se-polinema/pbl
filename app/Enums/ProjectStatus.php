<?php

namespace App\Enums;

/** Values of projects.status. */
enum ProjectStatus: string
{
    case Draft = 'draft';
    case Proposed = 'proposed';
    case Reviewing = 'reviewing';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Active = 'active';
    case Completed = 'completed';
}
