<?php

namespace App\Support\Access;

use App\Models\User;

/** Which route groups of config/ziggy.php a visitor's browser gets (SEC-19). */
class ZiggyGroups
{
    /** @return list<string> */
    public static function for(?User $user): array
    {
        if (! $user) {
            return ['public'];
        }

        return array_values(array_filter([
            'public',
            'app',
            $user->hasAnyRole([...User::STAFF_ROLES, 'admin']) ? 'staff' : null,
            $user->isAdmin() ? 'admin' : null,
        ]));
    }
}
