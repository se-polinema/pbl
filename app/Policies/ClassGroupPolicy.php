<?php

namespace App\Policies;

use App\Models\AcademicTerm;
use App\Models\ClassGroup;
use App\Models\User;

/** PRD-16 CLS-5: admin, and the program coordinator for their own study program. */
class ClassGroupPolicy extends Policy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $this->coordinatesAProgram($user);
    }

    /**
     * The program and term are null while the request is not yet validated. A
     * closed term is refused by before().
     */
    public function create(User $user, ?string $studyProgramId = null, ?AcademicTerm $term = null): bool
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

    public function view(User $user, ClassGroup $classGroup): bool
    {
        return $this->create($user, $classGroup->study_program_id);
    }

    /** Who is in a class and their status is the coordinator's work alone (PRD-17). */
    public function manageRoster(User $user, ClassGroup $classGroup): bool
    {
        return $this->coordinatesAProgram($user) && $classGroup->study_program_id === $user->study_program_id;
    }

    /**
     * Rolling up and uploading the lists of a term, for the coordinator's own
     * program. The term is the one written to, refused by before() when closed;
     * without it this only says whether the pages may be opened.
     */
    public function fillTerm(User $user, ?AcademicTerm $term = null): bool
    {
        return $this->coordinatesAProgram($user);
    }

    private function coordinatesAProgram(User $user): bool
    {
        return $user->hasRole('program_coordinator') && $user->study_program_id !== null;
    }
}
