<?php

namespace App\Policies;

use App\Models\ClassGroup;
use App\Models\User;

/** PRD-16 CLS-5: admin, and the program coordinator for their own study program. */
class ClassGroupPolicy extends Policy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $this->coordinatesAProgram($user);
    }

    /** The program is null while the request is not yet validated. */
    public function create(User $user, ?string $studyProgramId = null): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $this->coordinatesAProgram($user)
            && ($studyProgramId === null || $studyProgramId === $user->study_program_id);
    }

    public function update(User $user, ClassGroup $classGroup): bool
    {
        return $this->create($user, $classGroup->study_program_id);
    }

    public function delete(User $user, ClassGroup $classGroup): bool
    {
        return $this->create($user, $classGroup->study_program_id);
    }

    private function coordinatesAProgram(User $user): bool
    {
        return $user->hasRole('program_coordinator') && $user->study_program_id !== null;
    }
}
