<?php

namespace App\Enums;

/** Values of repositories.provider and git_identities.provider. */
enum GitHost: string
{
    case Github = 'github';
    case Gitlab = 'gitlab';
}
