<?php

namespace App\Enums;

/** Values of revision_requests.status. */
enum RevisionRequestStatus: string
{
    case Open = 'open';
    case Addressed = 'addressed';
    case Closed = 'closed';
}
