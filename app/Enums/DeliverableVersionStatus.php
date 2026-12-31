<?php

namespace App\Enums;

/** Values of deliverable_versions.status. */
enum DeliverableVersionStatus: string
{
    case Submitted = 'submitted';
    case RevisionRequested = 'revision_requested';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
}
