<?php

namespace App\Services;

use App\Enums\TaskColumn;
use App\Enums\TaskPriority;
use App\Models\Milestone;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class TaskService
{
    public function create(Team $team, Milestone $milestone, array $data): Task
    {
        if ($team->pbl_block_id !== $milestone->pbl_block_id) {
            throw new \DomainException('Tim dan milestone harus berada di blok PBL yang sama.');
        }

        if (! empty($data['assigned_to_id']) && ! $team->members()->where('user_id', $data['assigned_to_id'])->exists()) {
            throw new \DomainException('Pengguna bukan anggota tim ini.');
        }

        $column    = $data['column'] ?? TaskColumn::Todo;
        $maxOrder  = Task::where('team_id', $team->id)
            ->where('milestone_id', $milestone->id)
            ->where('column', $column)
            ->max('sort_order') ?? -1;

        return Task::create([
            'team_id'        => $team->id,
            'milestone_id'   => $milestone->id,
            'title'          => $data['title'],
            'description'    => $data['description'] ?? null,
            'column'         => $column,
            'sort_order'     => $maxOrder + 1,
            'assigned_to_id' => $data['assigned_to_id'] ?? null,
            'due_date'       => $data['due_date'] ?? null,
            'priority'       => $data['priority'] ?? TaskPriority::Medium,
        ]);
    }

    public function move(Task $task, TaskColumn $column, int $sortOrder): Task
    {
        $task->update(['column' => $column, 'sort_order' => $sortOrder]);

        return $task->refresh();
    }

    public function reorder(Team $team, array $orderedTaskIds): void
    {
        foreach ($orderedTaskIds as $index => $taskId) {
            Task::where('id', $taskId)
                ->where('team_id', $team->id)
                ->update(['sort_order' => $index]);
        }
    }

    public function update(Task $task, array $data): Task
    {
        return DB::transaction(function () use ($task, $data) {
            // An unchanged assignee is not checked again: they may have left the team since.
            if (array_key_exists('assigned_to_id', $data) && $data['assigned_to_id'] !== $task->assigned_to_id) {
                $assigneeId = $data['assigned_to_id'];
                $this->assign($task, $assigneeId ? User::findOrFail($assigneeId) : null);
            }

            $task->update(Arr::except($data, 'assigned_to_id'));

            return $task->refresh();
        });
    }

    public function assign(Task $task, ?User $user): Task
    {
        if ($user !== null) {
            $isMember = $task->team->members()->where('user_id', $user->id)->exists();
            if (!$isMember) {
                throw new \DomainException('Pengguna bukan anggota tim ini.');
            }
        }

        $task->update(['assigned_to_id' => $user?->id]);

        return $task->refresh();
    }

    public function delete(Task $task): void
    {
        $task->delete();
    }
}
