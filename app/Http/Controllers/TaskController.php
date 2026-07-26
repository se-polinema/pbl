<?php

namespace App\Http\Controllers;

use App\Models\Milestone;
use App\Models\Task;
use App\Models\Team;
use App\Services\TaskService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TaskController extends Controller
{
    public function __construct(private TaskService $taskService) {}

    public function index(Request $request, Team $team)
    {
        $milestoneId = $request->query('milestone_id');
        $milestone   = $milestoneId ? Milestone::findOrFail($milestoneId) : $team->block->milestones()->where('status', 'open')->first();

        $tasks = $team->tasks()
            ->when($milestone, fn($q) => $q->where('milestone_id', $milestone->id))
            ->with('assignedTo')
            ->orderBy('sort_order')
            ->get()
            ->groupBy('column');

        return Inertia::render('Tasks/Board', [
            'team'      => $team->load('members.user', 'project'),
            'milestone' => $milestone,
            'tasks'     => $tasks,
        ]);
    }

    public function store(Request $request, Team $team)
    {
        $data = $request->validate([
            'milestone_id' => 'required|exists:milestones,id',
            'title'        => 'required|string|max:255',
            'description'  => 'nullable|string',
            'column'       => 'nullable|in:todo,in_progress,review,done',
            'priority'     => 'nullable|in:low,medium,high',
            'due_date'     => 'nullable|date',
            'assigned_to_id' => 'nullable|exists:users,id',
        ]);

        $milestone = Milestone::findOrFail($data['milestone_id']);

        try {
            $this->taskService->create($team, $milestone, $data);
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Task berhasil dibuat.');
    }

    public function update(Request $request, Task $task)
    {
        $data = $request->validate([
            'title'          => 'sometimes|required|string|max:255',
            'description'    => 'nullable|string',
            'due_date'       => 'nullable|date',
            'priority'       => 'nullable|in:low,medium,high',
            'assigned_to_id' => 'nullable|exists:users,id',
        ]);

        $task->update($data);

        return back()->with('success', 'Task berhasil diperbarui.');
    }

    public function move(Request $request, Task $task)
    {
        $data = $request->validate([
            'column'     => 'required|in:todo,in_progress,review,done',
            'sort_order' => 'required|integer|min:0',
        ]);

        try {
            $this->taskService->move($task, $data['column'], $data['sort_order']);
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Task dipindahkan.');
    }

    public function reorder(Request $request, Team $team)
    {
        $data = $request->validate([
            'column'   => 'required|in:todo,in_progress,review,done',
            'task_ids' => 'required|array',
            'task_ids.*' => 'integer|exists:tasks,id',
        ]);

        try {
            $this->taskService->reorder($team, $data['column'], $data['task_ids']);
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Urutan task diperbarui.');
    }

    public function destroy(Task $task)
    {
        $this->taskService->delete($task);

        return back()->with('success', 'Task dihapus.');
    }
}
