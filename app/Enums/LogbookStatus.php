<?php

namespace App\Enums;

/** Values of logbooks.status; derived from the reviews (PRD-14, LOG-27). */
enum LogbookStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case NeedsRevision = 'needs_revision';
    case Verified = 'verified';
    case Rejected = 'rejected';
}
