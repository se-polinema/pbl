<?php

namespace App\Enums;

/** Values of originality_checks.status. */
enum OriginalityStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';
}
