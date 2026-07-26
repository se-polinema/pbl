<?php

namespace App\Services;

use App\Models\Milestone;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;

class TaskService
{
    private const VALID_COLUMNS = ['todo', 'in_progress', 'review', 'done'];

    public function create(Team $team, Milestone $milestone, array $data): Task
    {
        if ($team->pbl_block_id !== $milestone->pbl_block_id) {
            throw new \DomainException('Tim dan milestone harus berada di blok PBL yang sama.');
        }

        $column    = $data['column'] ?? 'todo';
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
            'priority'       => $data['priority'] ?? 'medium',
        ]);
    }

    public function move(Task $task, string $column, int $sortOrder): Task
    {
        if (!in_array($column, self::VALID_COLUMNS, true)) {
            throw new \DomainException('Kolom tidak valid. Pilihan: ' . implode(', ', self::VALID_COLUMNS));
        }

        $task->update(['column' => $column, 'sort_order' => $sortOrder]);

        return $task->refresh();
    }

    public function reorder(Team $team, string $column, array $orderedTaskIds): void
    {
        if (!in_array($column, self::VALID_COLUMNS, true)) {
            throw new \DomainException('Kolom tidak valid.');
        }

        foreach ($orderedTaskIds as $index => $taskId) {
            Task::where('id', $taskId)
                ->where('team_id', $team->id)
                ->update(['sort_order' => $index]);
        }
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
