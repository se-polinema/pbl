<?php

namespace App\Policies;

use App\Models\AcademicTerm;
use App\Models\User;

/** Terms are shared by all study programs, so only the admin manages them (PRD-18). */
class AcademicTermPolicy extends Policy
{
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
}
