<?php

namespace App\Enums;

/** Values of pbl_blocks.status. */
enum BlockStatus: string
{
    case Setup = 'setup';
    case Proposal = 'proposal';
    case Active = 'active';
    case Grading = 'grading';
    case Completed = 'completed';
}
