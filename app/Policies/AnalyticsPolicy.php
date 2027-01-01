<?php

namespace App\Policies;

use App\Models\Department;
use App\Models\PblBlock;
use App\Models\StudyProgram;
use App\Models\User;

class AnalyticsPolicy extends Policy
{
    /** Figures only. */
    protected array $openWhenClosed = ['*'];

    public function block(User $user, PblBlock $block): bool
    {
        return $this->scope->readsBlock($user, $block);
    }

    public function program(User $user, StudyProgram $program): bool
    {
        return $user->isAdmin()
            || ($user->hasAnyRole(['program_coordinator', 'kaprodi']) && $user->study_program_id === $program->id)
            || ($user->hasRole('kajur') && $user->department_id === $program->department_id);
    }

    public function department(User $user, Department $department): bool
    {
        return $user->isAdmin() || ($user->hasRole('kajur') && $user->department_id === $department->id);
    }
}
