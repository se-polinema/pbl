<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\Team;
use App\Models\User;

class TaskPolicy extends Policy
{
    public function viewAny(User $user, Team $team): bool
    {
        return $this->teamOrReader($user, $team);
    }

    public function create(User $user, Team $team): bool
    {
        return $this->studentMember($user, $team);
    }

    public function reorder(User $user, Team $team): bool
    {
        return $this->studentMember($user, $team);
    }

    public function update(User $user, Task $task): bool
    {
        return $task->team !== null && $this->studentMember($user, $task->team);
    }

    public function delete(User $user, Task $task): bool
    {
        return $this->update($user, $task);
    }
}
