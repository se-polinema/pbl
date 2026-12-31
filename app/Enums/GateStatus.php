<?php

namespace App\Enums;

/** Values of milestone_gates.status. */
enum GateStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
