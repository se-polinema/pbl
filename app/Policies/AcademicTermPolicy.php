<?php

namespace App\Policies;

use App\Models\AcademicTerm;
use App\Models\User;

/** Terms are shared by all study programs, so only the admin manages them (D81). */
class AcademicTermPolicy extends Policy
{
    protected array $openWhenClosed = ['view', 'viewAny', 'reopen'];

    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, AcademicTerm $term): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, AcademicTerm $term): bool
    {
        return $user->isAdmin();
    }

    public function activate(User $user, AcademicTerm $term): bool
    {
        return $user->isAdmin();
    }

    public function close(User $user, AcademicTerm $term): bool
    {
        return $user->isAdmin();
    }

    public function reopen(User $user, AcademicTerm $term): bool
    {
        return $user->isAdmin();
    }
}
