<?php

namespace App\Policies;

use App\Models\User;

/** Account provisioning (SEC-5). Students, partners and admins are not managed as staff. */
class UserPolicy extends Policy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $account): bool
    {
        return $user->isAdmin()
            && $account->hasAnyRole(User::STAFF_ROLES)
            && ! $account->hasAnyRole(['student', 'industry_partner', 'admin']);
    }
}
