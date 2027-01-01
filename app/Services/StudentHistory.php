<?php

namespace App\Services;

use App\Enums\ContributionScope;
use App\Enums\StudentStatus;
use App\Models\AcademicTerm;
use App\Models\ClassMember;
use App\Models\Contribution;
use App\Models\FormerTeamMember;
use App\Models\Logbook;
use App\Models\StudentTermStatus;
use App\Models\Task;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Support\Access\Scope;

/**
 * A student's own record, term by term: class, status, teams and what they did
 * in them. It stays readable after they left a team for leave (PRD-17).
 */
class StudentHistory
{
    public function __construct(private readonly Scope $scope) {}

    /** @return list<array> newest term first */
    public function of(User $student): array
    {
        $current = TeamMember::where('user_id', $student->id)->pluck('team_id');
        $teamIds = $current->concat(FormerTeamMember::where('user_id', $student->id)->pluck('team_id'))->unique();

        $teams = Team::with(['block', 'members.user:id,name', 'formerMembers.user:id,name'])->whereKey($teamIds)->get()
            ->filter(fn (Team $team) => $team->block !== null);
        $classes = ClassMember::with('classGroup:id,name')->where('user_id', $student->id)->get()->keyBy('academic_term_id');
        $statuses = StudentTermStatus::where('user_id', $student->id)->get()->keyBy('academic_term_id');
        $logbooks = Logbook::where('user_id', $student->id)->whereIn('team_id', $teamIds)->whereNotNull('week_start')
            ->with(['activities', 'marks'])->orderBy('week_start')->get()->groupBy('team_id');
        $tasks = Task::where('assigned_to_id', $student->id)->whereIn('team_id', $teamIds)->orderBy('title')->get()->groupBy('team_id');
        $factors = Contribution::where('user_id', $student->id)->whereIn('team_id', $teamIds)
            ->where('scope', ContributionScope::Overall)->get()->keyBy('team_id');

        $termIds = $classes->keys()->concat($statuses->keys())->concat($teams->pluck('block.academic_term_id'))->unique();

        return AcademicTerm::whereKey($termIds)->orderByDesc('start_date')->get()->map(fn (AcademicTerm $term) => [
            'id' => $term->id,
            'label' => $term->label,
            'class' => $classes->get($term->id)?->classGroup?->name,
            'status' => ($statuses->get($term->id)?->status ?? StudentStatus::Active)->value,
            'teams' => $teams->where('block.academic_term_id', $term->id)->sortBy('name')->map(fn (Team $team) => [
                'id' => $team->id,
                'name' => $team->name,
                'block' => $team->block->name,
                'left' => ! $current->contains($team->id),
                'teammates' => $team->members->concat($team->formerMembers)
                    ->where('user_id', '!=', $student->id)
                    ->map(fn ($member) => $member->user?->name)
                    ->filter()->unique()->sort()->values()->all(),
                'logbooks' => $logbooks->get($team->id, collect())->map(fn (Logbook $logbook) => [
                    'id' => $logbook->id,
                    'week' => $logbook->week_start->format('j M Y'),
                    'activities' => $logbook->activities->sortBy('activity_date')->map(fn ($activity) => [
                        'date' => $activity->activity_date->format('D j M'),
                        'description' => $activity->description,
                        'hours' => (float) $activity->hours,
                    ])->values()->all(),
                    'markedDays' => $logbook->marks->count(),
                    'hours' => (float) $logbook->activities->sum('hours'),
                    'status' => $logbook->status->value,
                ])->values()->all(),
                'tasks' => $tasks->get($team->id, collect())->map(fn (Task $task) => [
                    'id' => $task->id,
                    'title' => $task->title,
                    'column' => $task->column->value,
                ])->values()->all(),
                // Individual results reach students once the block is completed.
                'contribution' => $this->scope->gradesReleased($team->block) && $factors->has($team->id)
                    ? round((float) $factors[$team->id]->contribution_factor, 2)
                    : null,
            ])->values()->all(),
        ])->all();
    }
}
