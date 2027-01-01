<?php

namespace App\Policies;

use App\Models\PblBlock;
use App\Models\User;

class BlockPolicy extends Policy
{
    public function viewAny(User $user): bool
    {
        return $user->roles->isNotEmpty();
    }

    public function view(User $user, PblBlock $block): bool
    {
        return $this->scope->readsBlock($user, $block)
            || ($user->isStudent() && $this->scope->isEnrolled($user, $block));
    }

    public function viewEnrollments(User $user, PblBlock $block): bool
    {
        return $this->scope->readsBlock($user, $block);
    }

    /** The program is null while the form is only being shown. */
    public function create(User $user, ?string $studyProgramId = null): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->hasAnyRole(['program_coordinator', 'kaprodi'])
            && $user->study_program_id !== null
            && ($studyProgramId === null || $studyProgramId === $user->study_program_id);
    }

    public function enroll(User $user, PblBlock $block): bool
    {
        return $this->configures($user, $block);
    }

    public function assignClasses(User $user, PblBlock $block): bool
    {
        return $this->configures($user, $block);
    }

    public function import(User $user, PblBlock $block): bool
    {
        return $this->configures($user, $block);
    }

    public function clone(User $user, PblBlock $block): bool
    {
        return $this->configures($user, $block);
    }

    private function configures(User $user, PblBlock $block): bool
    {
        return $user->isAdmin() || $this->scope->coordinates($user, $block) || $this->scope->headsProgram($user, $block);
    }
}
