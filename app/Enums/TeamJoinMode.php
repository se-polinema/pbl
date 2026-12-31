<?php

namespace App\Enums;

/** Values of teams.join_mode. */
enum TeamJoinMode: string
{
    case Open = 'open';
    case LecturerAssign = 'lecturer_assign';
}
