<?php

/* Roster management, section 4: who worked together before (PRD-17). Information only. */

use App\Enums\TeamRole;
use App\Enums\TeamStatus;
use App\Models;

require_once __DIR__.'/../Authorization/world.php';

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
    $this->w = authWorld();
    $this->w->team->update(['class_group_id' => $this->w->classGroup->id]);

    $earlier = Models\AcademicTerm::factory()->create([
        'start_date' => '2025-02-01', 'semester_type' => 'even', 'academic_year' => 2024,
    ]);
    $block = Models\PblBlock::factory()->create(['study_program_id' => $this->w->programA->id, 'academic_term_id' => $earlier->id]);
    $this->past = Models\Team::factory()->create(['pbl_block_id' => $block->id, 'name' => 'Tim Lama']);

    // student and freeStudent were in it; mate too, until they went on leave.
    foreach (['student', 'freeStudent'] as $key) {
        Models\TeamMember::create(['team_id' => $this->past->id, 'user_id' => $this->w->{$key}->id, 'role' => TeamRole::Member, 'joined_at' => now()]);
    }
    Models\FormerTeamMember::create(['team_id' => $this->past->id, 'user_id' => $this->w->mate->id, 'left_at' => now()]);
});

function togetherProps($test, Models\User $user, string $url): array
{
    app()->forgetScopedInstances();

    return json_decode(json_encode($test->actingAs($user)->get($url)->assertOk()->viewData('page')['props']), true);
}

it('shows the lecturers of a team which members were together before', function () {
    $props = togetherProps($this, $this->w->lecturer, route('teams.show', $this->w->team));

    expect($props['together'])->toBe([
        ['team' => 'Tim Lama', 'term' => 'Genap 2024/2025', 'members' => ['mate', 'student']],
    ]);
});

it('shows a student only what they were part of', function () {
    // mate and freeStudent shared a second team the student had no part in.
    $other = Models\Team::factory()->create(['pbl_block_id' => $this->past->pbl_block_id, 'name' => 'Tim Lain']);
    Models\TeamMember::create(['team_id' => $other->id, 'user_id' => $this->w->mate->id, 'role' => TeamRole::Member, 'joined_at' => now()]);
    Models\TeamMember::create(['team_id' => $other->id, 'user_id' => $this->w->freeStudent->id, 'role' => TeamRole::Member, 'joined_at' => now()]);
    Models\TeamMember::create(['team_id' => $this->w->team->id, 'user_id' => $this->w->freeStudent->id, 'role' => TeamRole::Member, 'joined_at' => now()]);

    $mine = togetherProps($this, $this->w->student, route('teams.show', $this->w->team));
    $staff = togetherProps($this, $this->w->lecturer, route('teams.show', $this->w->team));

    expect(array_column($mine['together'], 'team'))->toBe(['Tim Lama'])
        ->and(array_column($staff['together'], 'team'))->toEqualCanonicalizing(['Tim Lain', 'Tim Lama']);
});

it('names the earlier teammates beside a student who may be added', function () {
    $this->w->team->update(['status' => TeamStatus::Active]);

    $props = togetherProps($this, $this->w->coordinator, route('teams.show', $this->w->team));
    $candidate = collect($props['candidates'])->firstWhere('value', $this->w->freeStudent->id);

    expect($candidate['history'])->toBe(['mate, student in Tim Lama (Genap 2024/2025)']);
});

it('names them beside each team offered on the Approvals list', function () {
    $this->w->team->update(['max_members' => 5]);

    $props = togetherProps($this, $this->w->coordinator, route('approvals.index', ['type' => 'students']));
    $item = collect($props['items'])->firstWhere('userId', $this->w->freeStudent->id);
    $team = collect($item['teams'])->firstWhere('value', $this->w->team->id);

    expect($team['history'])->toBe(['mate, student in Tim Lama (Genap 2024/2025)']);
});
