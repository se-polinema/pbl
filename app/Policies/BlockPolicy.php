<?php

namespace App\Policies;

use App\Models\AcademicTerm;
use App\Models\PblBlock;
use App\Models\User;

class BlockPolicy extends Policy
{
    /** Cloning only reads this block; clone() checks the term copied into. */
    protected array $openWhenClosed = ['view', 'viewAny', 'viewEnrollments', 'clone'];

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

    /**
     * The program and term are null while the form is only being shown. A closed
     * term is refused by before().
     */
    public function create(User $user, ?string $studyProgramId = null, ?AcademicTerm $term = null): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->hasRole('program_coordinator')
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

    /** The term copied into is null where only the button is being offered. */
    public function clone(User $user, PblBlock $block, ?AcademicTerm $into = null): bool
    {
        return $this->configures($user, $block) && ! $into?->isClosed();
    }

    private function configures(User $user, PblBlock $block): bool
    {
        return $user->isAdmin() || $this->scope->coordinates($user, $block);
    }
}
