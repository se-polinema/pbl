<?php

namespace App\Enums;

/** Values of team_members.role. */
enum TeamRole: string
{
    case Leader = 'leader';
    case Member = 'member';
}
