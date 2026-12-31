<?php

use App\Models\Contribution;
use App\Models\PblBlock;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $block = PblBlock::factory()->create();
    $this->team = Team::factory()->forBlock($block->id)->active()->create();
    $this->member = User::factory()->create();
    TeamMember::create(['team_id' => $this->team->id, 'user_id' => $this->member->id, 'joined_at' => now()]);
});

it('performs no database write when the contributions page is viewed', function () {
    $writes = [];
    DB::listen(function ($query) use (&$writes) {
        if (preg_match('/^\s*(insert|update|delete)\b/i', $query->sql)) {
            $writes[] = $query->sql;
        }
    });

    $this->actingAs($this->member)
        ->get(route('contributions.show', $this->team))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Contributions/Show')->has('individualGrades', 1));

    expect($writes)->toBe([]);
});

it('recomputes contributions on the recalculate action', function () {
    $this->actingAs($this->member)
        ->post(route('contributions.recalculate', $this->team))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(Contribution::where('team_id', $this->team->id)->count())->toBe(1);
});
