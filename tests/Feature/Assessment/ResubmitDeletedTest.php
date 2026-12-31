<?php

use App\Models\Milestone;
use App\Models\Team;
use App\Models\TeamMember;
use App\Services\PeerAssessmentService;

test('resubmitting restores a soft-deleted assessment or reflection', function (string $kind) {
    $team      = Team::factory()->create();
    $milestone = Milestone::factory()->create(['pbl_block_id' => $team->pbl_block_id]);
    [$member, $mate] = TeamMember::factory()->count(2)->create(['team_id' => $team->id])
        ->map->user->all();

    $scores  = ['contribution' => 3, 'communication' => 3, 'quality' => 3];
    $service = app(PeerAssessmentService::class);
    $submit  = fn () => match ($kind) {
        'peer'       => $service->submitPeer($milestone, $member, $mate, $team, $scores),
        'self'       => $service->submitSelf($milestone, $member, $team, $scores),
        'reflection' => $service->submitReflection($milestone, $member, $team, [
            'what_went_well' => 'a', 'what_to_improve' => 'b', 'learning_outcome' => 'c',
        ]),
    };

    $first = $submit();
    $first->delete();
    $second = $submit();

    expect($second->id)->toBe($first->id)
        ->and($second->fresh()->trashed())->toBeFalse();
})->with(['peer', 'self', 'reflection']);
