<?php

namespace App\Enums;

/** Values of logbook_evidences.verification_status. */
enum EvidenceVerificationStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Failed = 'failed';
    case Manual = 'manual';
}
