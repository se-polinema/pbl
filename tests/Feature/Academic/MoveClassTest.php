<?php

/* PRD-16: an enrolled student can be moved to another class of the block, unless they are in a team. */

use App\Models\PblBlock;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\PblBlockService;
use Database\Seeders\ReferenceSeeder;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    (new ReferenceSeeder)->run();
    config(['inertia.ssr.enabled' => false]);

    $this->block       = PblBlock::factory()->create();
    $this->coordinator = tap(User::factory()->create(['study_program_id' => $this->block->study_program_id]))
        ->assignRole('program_coordinator');
    $this->student     = tap(User::factory()->create())->assignRole('student');
    $this->enrollment  = enroll($this->block, $this->student, '3A');
    $this->other       = app(PblBlockService::class)->classNamed($this->block, '3B');
});

function moveClass($test, User $actor, string $classId, ?PblBlock $block = null)
{
    return $test->actingAs($actor)->patch(
        route('blocks.enrollments.class', [$block ?? $test->block, $test->enrollment]),
        ['class_group_id' => $classId]
    );
}

it('moves a student without a team and records it', function () {
    moveClass($this, $this->coordinator, $this->other->id)->assertSessionHasNoErrors();

    expect($this->enrollment->fresh()->class_group_id)->toBe($this->other->id)
        ->and(Activity::where('subject_id', $this->enrollment->id)->where('causer_id', $this->coordinator->id)->exists())->toBeTrue();
});

it('refuses while the student is in a team of the block', function () {
    $team = Team::factory()->create(['pbl_block_id' => $this->block->id, 'class_group_id' => $this->enrollment->class_group_id]);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $this->student->id]);

    moveClass($this, $this->coordinator, $this->other->id)->assertSessionHasErrors('class_group_id');

    expect($this->enrollment->fresh()->class_group_id)->not->toBe($this->other->id);
});

it('refuses a class of another program and an enrollment of another block', function () {
    $elsewhere = PblBlock::factory()->create();
    $foreign   = app(PblBlockService::class)->classNamed($elsewhere, '3C');

    moveClass($this, $this->coordinator, $foreign->id)->assertSessionHasErrors('class_group_id');
    $admin = tap(User::factory()->create())->assignRole('admin');
    moveClass($this, $admin, $this->other->id, $elsewhere)->assertNotFound();
});

it('is forbidden to the student', function () {
    moveClass($this, $this->student, $this->other->id)->assertForbidden();
});
