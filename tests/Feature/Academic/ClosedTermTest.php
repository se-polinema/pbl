<?php

/* Closing a term: its blocks can be read and exported, and nothing of them changes (D83). */

use App\Enums\StudentStatus;
use App\Jobs\VerifyLogbookEvidence;
use App\Models;
use App\Services\AcademicTermService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;

require_once __DIR__.'/../Authorization/world.php';
require_once __DIR__.'/../Authorization/matrix.php';

beforeEach(function () {
    Notification::fake();
    Http::fake();
    config(['inertia.ssr.enabled' => false]);
});

/**
 * Writes that stay possible, because they are not part of a block's record: the
 * public showcase and its comments, which go on after the semester, and the
 * admin's own screens.
 */
const WRITES_LEFT_OPEN = [
    'showcase.publish', 'showcase.feature', 'showcase.unfeature',
    'showcase.comments.approve', 'showcase.comments.reject',
    // Cloning only reads the block; the term it copies into is checked below.
    'blocks.clone',
    'admin.settings.update', 'admin.staff.store', 'admin.staff.import', 'admin.staff.update',
    // Refused by rules of their own, tested below.
    'admin.terms.store', 'admin.terms.update', 'admin.terms.destroy', 'admin.terms.activate', 'admin.terms.close', 'admin.terms.reopen',
];

/** Pages that are only a form for a write, so a closed term refuses them too. */
const FORMS_OF_WRITES = ['projects.create', 'projects.revise', 'teams.create', 'students.import'];

function closedWorld($test, string $case): array
{
    $w = authWorld();
    $row = authorizationMatrix()[$case];

    if (isset($row['before'])) {
        $row['before']($w);
    }

    $w->term->forceFill(['is_active' => false, 'closed_at' => now()])->save();
    $test->withSession(['active_term_id' => $w->term->id]);

    return [$w, $row];
}

/** What the matrix leaves to validation, and the rule needs: which term is written to. */
function termInput(string $route, object $w): array
{
    return match ($route) {
        'classes.rollup.store', 'classes.upload.store' => ['academic_term_id' => $w->term->id],
        default => [],
    };
}

$rows = fn (bool $writes) => array_values(array_filter(
    array_keys(authorizationMatrix()),
    fn (string $case) => (authorizationMatrix()[$case]['method'] !== 'GET') === $writes,
));

it('refuses every write in a closed term', function (string $case) {
    [$w, $row] = closedWorld($this, $case);
    $route = explode('#', $case)[0];

    foreach (ACTORS as $actor) {
        $data = (isset($row['data']) ? $row['data']($w) : []) + termInput($route, $w);
        $status = requestAs($this, $w->{$actor}, $row['method'], $row['url']($w), $data)->getStatusCode();

        expect($status)->toBe(403, "{$case} as {$actor}");
    }
})->with(array_values(array_filter($rows(true), fn ($case) => ! in_array(explode('#', $case)[0], WRITES_LEFT_OPEN, true))));

it('keeps every page and export of a closed term readable', function (string $case) {
    [$w, $row] = closedWorld($this, $case);

    foreach (ACTORS as $actor) {
        $status = requestAs($this, $w->{$actor}, 'GET', $row['url']($w))->getStatusCode();

        expect($status === 403 ? 'denied' : 'allowed')
            ->toBe(in_array($actor, $row['allow'], true) ? 'allowed' : 'denied', "{$case} as {$actor}");
    }
})->with(array_values(array_filter($rows(false), fn ($case) => ! in_array(explode('#', $case)[0], FORMS_OF_WRITES, true))));

it('names only real routes as left open', function () {
    $routes = array_map(fn ($case) => explode('#', $case)[0], array_keys(authorizationMatrix()));

    expect(array_diff([...WRITES_LEFT_OPEN, ...FORMS_OF_WRITES], $routes))->toBe([]);
});

describe('closing and reopening', function () {
    beforeEach(function () {
        $this->w = authWorld();
        $this->old = Models\AcademicTerm::factory()->create(['start_date' => '2025-02-01', 'end_date' => '2025-06-30']);
    });

    it('closes a term that is not active, and reopens it with a reason', function () {
        $this->actingAs($this->w->admin)->post(route('admin.terms.close', $this->old))->assertSessionHasNoErrors();

        expect($this->old->fresh()->isClosed())->toBeTrue();

        $this->actingAs($this->w->admin)->post(route('admin.terms.reopen', $this->old))->assertSessionHasErrors('reason');
        $this->actingAs($this->w->admin)->post(route('admin.terms.reopen', $this->old), ['reason' => 'A grade was missing.'])
            ->assertSessionHasNoErrors();

        expect($this->old->fresh()->isClosed())->toBeFalse()
            ->and(Activity::where('description', 'academic term closed')->sole()->causer_id)->toBe($this->w->admin->id)
            ->and(Activity::where('description', 'academic term reopened')->sole()->properties['reason'])->toBe('A grade was missing.');
    });

    it('does not close the active term', function () {
        $this->actingAs($this->w->admin)->post(route('admin.terms.close', $this->w->term))->assertSessionHasErrors('term');

        expect($this->w->term->fresh()->isClosed())->toBeFalse();
    });

    it('neither edits, deletes nor activates a closed term', function () {
        app(AcademicTermService::class)->close($this->old, $this->w->admin);

        $data = ['semester_type' => 'even', 'academic_year' => 2040, 'start_date' => '2041-02-01', 'end_date' => '2041-06-30'];
        $this->actingAs($this->w->admin)->patch(route('admin.terms.update', $this->old), $data)->assertForbidden();
        $this->actingAs($this->w->admin)->delete(route('admin.terms.destroy', $this->old))->assertForbidden();
        $this->actingAs($this->w->admin)->post(route('admin.terms.activate', $this->old), ['acknowledged' => true])->assertForbidden();
    });
});

describe('around a closed term', function () {
    beforeEach(function () {
        $this->w = authWorld();
        $this->w->term->update(['start_date' => '2026-02-01', 'is_active' => false]);
        $this->next = Models\AcademicTerm::factory()->create(['start_date' => '2026-08-01', 'is_active' => true]);
        $this->close = fn (Models\AcademicTerm $term) => app(AcademicTermService::class)->close($term, $this->w->admin);

        $this->class = Models\ClassGroup::factory()->create([
            'study_program_id' => $this->w->programA->id, 'academic_term_id' => $this->w->term->id, 'name' => 'TI-2A', 'level' => 2,
        ]);
        $this->last = Models\ClassGroup::factory()->create([
            'study_program_id' => $this->w->programA->id, 'academic_term_id' => $this->w->term->id, 'name' => 'TI-4A', 'level' => 4,
        ]);
        foreach (['student' => $this->class, 'mate' => $this->last] as $who => $class) {
            Models\ClassMember::create([
                'user_id' => $this->w->{$who}->id, 'class_group_id' => $class->id, 'academic_term_id' => $this->w->term->id,
            ]);
        }
    });

    it('rolls classes up out of it and records who graduated', function () {
        ($this->close)($this->w->term);

        app()->forgetScopedInstances();
        $this->actingAs($this->w->coordinator)->post(route('classes.rollup.store'), [
            'academic_term_id' => $this->next->id, 'from' => $this->w->term->id,
            'classes' => [['id' => $this->class->id, 'name' => 'TI-3A'], ['id' => $this->last->id]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        expect(Models\ClassMember::where('user_id', $this->w->student->id)->where('academic_term_id', $this->next->id)->exists())->toBeTrue()
            ->and(Models\StudentTermStatus::where('user_id', $this->w->mate->id)->where('academic_term_id', $this->w->term->id)->sole()->status)
            ->toBe(StudentStatus::Graduated);
    });

    it('clones its blocks into an open term, never into a closed one', function () {
        ($this->close)($this->w->term);
        $other = Models\AcademicTerm::factory()->create();
        ($this->close)($other);

        app()->forgetScopedInstances();
        $this->actingAs($this->w->coordinator)->post(route('blocks.clone', $this->w->block), ['academic_term_id' => $other->id])
            ->assertForbidden();
        $this->actingAs($this->w->coordinator)->post(route('blocks.clone', $this->w->block), ['academic_term_id' => $this->next->id])
            ->assertRedirect()->assertSessionHasNoErrors();

        expect(Models\PblBlock::where('academic_term_id', $this->next->id)->count())->toBe(1);
    });

    it('takes no block, class or upload of its own', function () {
        ($this->close)($this->w->term);
        app()->forgetScopedInstances();

        $this->actingAs($this->w->coordinator)->withSession(['active_term_id' => $this->w->term->id])
            ->post(route('classes.upload.preview'))->assertForbidden();
    });

    it('drops out of the review queue and the approvals list', function () {
        $this->withSession(['active_term_id' => $this->w->term->id]);
        $counts = fn () => [
            $this->actingAs($this->w->lecturer)->get(route('review.index'))->viewData('page')['props']['auth']['reviewCount'],
            $this->actingAs($this->w->coordinator)->get(route('approvals.index'))->viewData('page')['props']['auth']['approvalCount'],
        ];

        app()->forgetScopedInstances();
        [$reviews, $approvals] = $counts();
        ($this->close)($this->w->term);
        app()->forgetScopedInstances();

        expect($reviews)->toBeGreaterThan(0)->and($approvals)->toBeGreaterThan(0)
            ->and($counts())->toBe([0, 0]);
    });

    it('says on its pages that it is closed', function () {
        $closedTerm = function (string $url, Models\AcademicTerm $selected) {
            app()->forgetScopedInstances();

            return $this->actingAs($this->w->coordinator)->withSession(['active_term_id' => $selected->id])
                ->get($url)->viewData('page')['props']['closedTerm'];
        };
        ($this->close)($this->w->term);
        $label = $this->w->term->label;

        // A page of one of its blocks, whatever the header says.
        expect($closedTerm(route('blocks.show', $this->w->block), $this->next))->toBe($label)
            // A list of the term chosen in the header.
            ->and($closedTerm(route('classes.index'), $this->w->term))->toBe($label)
            ->and($closedTerm(route('classes.index'), $this->next))->toBeNull();
    });

    it('is left alone by the evidence check and the attainment recomputation', function () {
        $evidence = $this->w->submittedActivity->evidences()->create(['logbook_id' => $this->w->submittedLogbook->id, 'type' => 'git_commit', 'commit_hash' => str_repeat('a', 40)]);
        $expected = $this->w->submittedLogbook->expectations()->create(['lecturer_id' => $this->w->lecturer->id, 'due_at' => now()->subDay(), 'state' => 'pending']);
        Models\CpmkAttainment::create([
            'team_id' => $this->w->team->id, 'cpmk_id' => Models\Cpmk::factory()->create()->id, 'score' => 80, 'computed_at' => now(),
        ]);
        ($this->close)($this->w->term);
        app()->forgetScopedInstances();

        app()->call([new VerifyLogbookEvidence($this->w->submittedLogbook), 'handle']);
        $this->artisan('attainments:recompute')->assertSuccessful();
        $this->artisan('logbooks:mark-missed-reviews')->assertSuccessful();
        expect($expected->fresh()->state->value)->toBe('pending');

        expect($evidence->fresh()->verification_status->value)->toBe('pending')
            ->and(Models\CpmkAttainment::where('team_id', $this->w->team->id)->count())->toBe(1);
    });
});
