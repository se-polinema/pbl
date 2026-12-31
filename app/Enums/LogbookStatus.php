<?php

namespace App\Enums;

/** Values of logbooks.status. */
enum LogbookStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Verified = 'verified';
    case Rejected = 'rejected';
}
