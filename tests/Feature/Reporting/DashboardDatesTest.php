<?php

use App\Models\Milestone;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Database\Seeders\ReferenceSeeder;

it('sends upcoming milestone dates to students as short dates, not timestamps', function () {
    (new ReferenceSeeder)->run();
    config(['inertia.ssr.enabled' => false]);

    $student = tap(User::factory()->create())->assignRole('student');
    $team    = Team::factory()->create();
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $student->id]);
    $due = now()->addWeek();
    Milestone::factory()->create(['pbl_block_id' => $team->pbl_block_id, 'due_date' => $due->toDateString()]);

    $this->actingAs($student)->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('student.upcomingMilestones.0.due_date', $due->format('d M')));
});
