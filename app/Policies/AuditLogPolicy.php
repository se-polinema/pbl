<?php

namespace App\Policies;

use App\Models\User;

class AuditLogPolicy extends Policy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
