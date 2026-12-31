<?php

namespace App\Enums;

/** Values of projects.sharing_mode. */
enum ProjectSharingMode: string
{
    case Exclusive = 'exclusive';
    case Shared = 'shared';
}
