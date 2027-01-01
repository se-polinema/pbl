<?php

namespace App\Enums;

/** The kinds of work that wait on a coordinator, in the order of the Approvals list; also its type filter. */
enum ApprovalType: string
{
    case Proposals = 'proposals';
    case Students = 'students';
    case Milestones = 'milestones';
    case Defenses = 'defenses';
    case Classes = 'classes';
    case Verdicts = 'verdicts';
}
