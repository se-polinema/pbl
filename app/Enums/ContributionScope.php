<?php

namespace App\Enums;

/** Values of contributions.scope. */
enum ContributionScope: string
{
    case Overall = 'overall';
    case PerMilestone = 'per_milestone';
}
