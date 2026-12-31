<?php

use App\Models\Milestone;
use App\Models\PblBlock;
use App\Models\Task;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $block = PblBlock::factory()->create();
    $this->team = Team::factory()->forBlock($block->id)->active()->create();
    $this->milestone = Milestone::factory()->create(['pbl_block_id' => $block->id]);
    Role::findOrCreate('student', 'web');
    $this->member = User::factory()->create();
    $this->member->assignRole('student');
    $this->outsider = User::factory()->create();
    TeamMember::create(['team_id' => $this->team->id, 'user_id' => $this->member->id, 'joined_at' => now()]);
});

it('rejects creating a task assigned to someone outside the team', function () {
    $this->actingAs($this->member)
        ->post(route('tasks.store', $this->team), [
            'milestone_id'   => $this->milestone->id,
            'title'          => 'Draw the schema',
            'assigned_to_id' => $this->outsider->id,
        ])
        ->assertSessionHasErrors('assigned_to_id');

    expect(Task::count())->toBe(0);
});

it('rejects reassigning a task to someone outside the team', function () {
    $task = Task::factory()->create(['team_id' => $this->team->id, 'milestone_id' => $this->milestone->id]);

    $this->actingAs($this->member)
        ->patch(route('tasks.update', $task), ['assigned_to_id' => $this->outsider->id])
        ->assertSessionHasErrors('assigned_to_id');

    expect($task->fresh()->assigned_to_id)->toBeNull();
});

it('assigns and unassigns a team member', function () {
    $task = Task::factory()->create(['team_id' => $this->team->id, 'milestone_id' => $this->milestone->id]);

    $this->actingAs($this->member)
        ->patch(route('tasks.update', $task), ['assigned_to_id' => $this->member->id])
        ->assertSessionHasNoErrors();
    expect($task->fresh()->assigned_to_id)->toBe($this->member->id);

    $this->actingAs($this->member)->patch(route('tasks.update', $task), ['assigned_to_id' => null]);
    expect($task->fresh()->assigned_to_id)->toBeNull();
});
