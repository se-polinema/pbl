<?php

namespace App\Http\Controllers;

use App\Support\TeamHub;
use App\Http\Resources\User\UserPresenter;
use App\Enums\MilestoneStatus;
use App\Enums\TaskColumn;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Milestone;
use App\Models\Task;
use App\Models\Team;
use App\Services\TaskService;
use App\Support\Access\Abilities;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use App\Support\Uuid;

class TaskController extends Controller
{
    public function __construct(private TaskService $taskService) {}

    public function index(Request $request, Team $team)
    {
        Gate::authorize('viewAny', [Task::class, $team]);

        $milestoneId = Uuid::orFail($request->query('milestone_id'));
        $milestone   = $milestoneId ? $team->block->milestones()->findOrFail($milestoneId) : $team->block->milestones()->where('status', MilestoneStatus::Open)->first();

        $tasks = $team->tasks()
            ->when($milestone, fn($q) => $q->where('milestone_id', $milestone->id))
            ->with('assignedTo')
            ->orderBy('sort_order')
            ->get()
            ->groupBy('column');

        $can = Abilities::of(['manage' => ['create', [Task::class, $team]]]);
        $team->load('members.user', 'project');

        $presenter = UserPresenter::for($request->user(), $team->block, $team);
        $presenter->on($tasks->flatten(1), 'assignedTo');
        $presenter->on($team, 'members.user');

        return Inertia::render('Tasks/Board', [
            'hub' => TeamHub::for(auth()->user(), $team, 'tasks'),
            'team'      => $team,
            'milestone' => $milestone,
            'tasks'     => $tasks,
            'can'       => $can,
        ]);
    }

    public function store(StoreTaskRequest $request, Team $team)
    {
        $data = $request->validated();
        $milestone = Milestone::findOrFail($data['milestone_id']);

        try {
            $this->taskService->create($team, $milestone, $data);
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Task berhasil dibuat.');
    }

    public function update(UpdateTaskRequest $request, Task $task)
    {
        try {
            $this->taskService->update($task, $request->validated());
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Task berhasil diperbarui.');
    }

    public function move(Request $request, Task $task)
    {
        Gate::authorize('update', $task);

        $data = $request->validate([
            'column'     => ['required', Rule::enum(TaskColumn::class)],
            'sort_order' => 'required|integer|min:0',
        ]);

        $this->taskService->move($task, $request->enum('column', TaskColumn::class), $data['sort_order']);

        return back()->with('success', 'Task dipindahkan.');
    }

    public function reorder(Request $request, Team $team)
    {
        Gate::authorize('reorder', [Task::class, $team]);

        $data = $request->validate([
            'column'   => ['required', Rule::enum(TaskColumn::class)],
            'task_ids' => 'required|array',
            'task_ids.*' => 'bail|uuid|exists:tasks,id',
        ]);

        $this->taskService->reorder($team, $data['task_ids']);

        return back()->with('success', 'Urutan task diperbarui.');
    }

    public function destroy(Task $task)
    {
        Gate::authorize('delete', $task);

        $this->taskService->delete($task);

        return back()->with('success', 'Task dihapus.');
    }
}
