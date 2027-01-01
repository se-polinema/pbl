<?php

namespace App\Enums;

/** Values of logbook_reviews.decision; a review may also carry none. */
enum ReviewDecision: string
{
    case Approve = 'approve';
    case RequestRevision = 'request_revision';
}
