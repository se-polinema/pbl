<?php

/* Activating a term: exactly one, by hand, after the unfinished work is listed (PRD-18). */

use App\Enums\BlockStatus;
use App\Enums\DeliverableStatus;
use App\Enums\LogbookStatus;
use App\Models;
use Database\Seeders\ReferenceSeeder;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
    (new ReferenceSeeder)->run();
    $this->admin = tap(Models\User::factory()->create())->assignRole('admin');
    $this->current = Models\AcademicTerm::factory()->create([
        'start_date' => '2026-09-01', 'end_date' => '2027-01-31', 'is_active' => true,
    ]);
    $this->next = Models\AcademicTerm::factory()->create(['start_date' => '2027-02-01', 'end_date' => '2027-06-30']);
});

/** One of each kind of unfinished work in the term, and the same again finished. */
function termWork(Models\AcademicTerm $term): void
{
    $block = Models\PblBlock::factory()->create(['academic_term_id' => $term->id, 'status' => BlockStatus::Active, 'name' => 'PBL TI 5']);
    Models\PblBlock::factory()->create(['academic_term_id' => $term->id, 'status' => BlockStatus::Completed]);
    $team = Models\Team::factory()->create(['pbl_block_id' => $block->id]);
    $milestone = fn () => Models\Milestone::factory()->create(['pbl_block_id' => $block->id])->id;

    Models\Defense::factory()->create(['team_id' => $team->id, 'milestone_id' => $milestone(), 'verdict' => null]);
    Models\Defense::factory()->create(['team_id' => $team->id, 'milestone_id' => $milestone(), 'verdict' => 'pass']);

    $deliverable = fn (DeliverableStatus $status) => Models\Deliverable::factory()->create([
        'team_id' => $team->id, 'milestone_id' => $milestone(), 'status' => $status,
    ]);
    $deliverable(DeliverableStatus::Submitted);
    $deliverable(DeliverableStatus::Draft);
    Models\Assessment::factory()->create(['team_id' => $team->id, 'deliverable_id' => $deliverable(DeliverableStatus::Accepted)->id]);

    foreach ([LogbookStatus::Submitted, LogbookStatus::Submitted, LogbookStatus::Verified] as $status) {
        Models\Logbook::factory()->create(['team_id' => $team->id, 'milestone_id' => $milestone(), 'status' => $status]);
    }
}

it('lists what is unfinished in the active term', function () {
    termWork($this->current);
    termWork($this->next);

    $this->actingAs($this->admin)->get(route('admin.terms.index'))->assertInertia(fn ($page) => $page
        ->where('unfinished', [
            ['label' => 'Blocks not completed', 'count' => 1, 'items' => ['PBL TI 5']],
            ['label' => 'Defenses without a verdict', 'count' => 1, 'items' => ['PBL TI 5: 1']],
            ['label' => 'Deliverables not graded', 'count' => 1, 'items' => ['PBL TI 5: 1']],
            ['label' => 'Logbooks waiting for review', 'count' => 2, 'items' => ['PBL TI 5: 2']],
        ]));
});

it('activates a term and leaves it the only active one', function () {
    $this->actingAs($this->admin)->post(route('admin.terms.activate', $this->next))->assertSessionHasNoErrors();

    expect(Models\AcademicTerm::where('is_active', true)->pluck('id')->all())->toBe([$this->next->id]);

    $entry = Activity::where('description', 'academic term activated')->sole();

    expect($entry->subject_id)->toBe($this->next->id)
        ->and($entry->causer_id)->toBe($this->admin->id)
        ->and($entry->properties['continued_anyway'])->toBeFalse();
});

it('asks before leaving unfinished work behind, and logs that the admin went on', function () {
    termWork($this->current);

    $this->actingAs($this->admin)->post(route('admin.terms.activate', $this->next))->assertSessionHasErrors('term');

    expect($this->next->fresh()->is_active)->toBeFalse()->and($this->current->fresh()->is_active)->toBeTrue();

    $this->actingAs($this->admin)->post(route('admin.terms.activate', $this->next), ['acknowledged' => true])
        ->assertSessionHasNoErrors();

    $entry = Activity::where('description', 'academic term activated')->sole();

    expect($this->next->fresh()->is_active)->toBeTrue()
        ->and($this->current->fresh()->is_active)->toBeFalse()
        ->and($entry->properties['continued_anyway'])->toBeTrue()
        ->and($entry->properties['unfinished']['Logbooks waiting for review'])->toBe(2);
});
