<?php

use App\Enums\TeamStatus;
use App\Models\PblBlock;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;

it('returns the team of a student while it is forming or active', function (TeamStatus $status, bool $visible) {
    $student = User::factory()->create();
    $team = Team::factory()->forBlock(PblBlock::factory()->create()->id)->create(['status' => $status]);
    TeamMember::create(['team_id' => $team->id, 'user_id' => $student->id, 'joined_at' => now()]);

    expect($student->activeTeam()?->id)->toBe($visible ? $team->id : null);
})->with([
    'forming'   => [TeamStatus::Forming, true],
    'active'    => [TeamStatus::Active, true],
    'completed' => [TeamStatus::Completed, false],
]);
