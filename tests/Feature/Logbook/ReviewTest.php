<?php

/* Several lecturers review a submitted week (PRD-14, LOG-21 to LOG-31). */

use App\Models;
use App\Notifications\LogbookResubmitted;
use App\Notifications\LogbookReviewed;
use App\Services\ReviewQueue;
use Carbon\Carbon;
use Illuminate\Support\Facades\Notification;

require_once __DIR__.'/world.php';

beforeEach(fn () => freezeLogbookDay());
afterEach(fn () => \Carbon\Carbon::setTestNow());

function waitingFor(Models\User $lecturer): int
{
    app()->forgetScopedInstances();

    return app(ReviewQueue::class)->counts($lecturer)['logbooks'];
}

/** Every lecturer of the class approves the current version. */
function approveByAll(object $w, Models\Logbook $logbook): void
{
    foreach ($w->reviewers as $lecturer) {
        review($logbook, $lecturer);
    }
}

it('verifies a week only when every lecturer of the class has approved it', function () {
    $w = logbookWorld();
    $logbook = handIn($w);
    expect($w->reviewers->count())->toBeGreaterThan(1);

    review($logbook, $w->reviewers[0]);
    expect(statusOf($logbook))->toBe('submitted')
        ->and(waitingFor($w->reviewers[0]))->toBe(0)
        ->and(waitingFor($w->reviewers[1]))->toBe(1);
    Notification::assertSentTo($w->student, LogbookReviewed::class);

    foreach ($w->reviewers->slice(1) as $lecturer) {
        review($logbook, $lecturer);
    }
    expect(statusOf($logbook))->toBe('verified');
});

it('lets a comment stand without deciding', function () {
    $w = logbookWorld();
    $logbook = handIn($w);
    review($logbook, $w->lecturer, null, 'Good detail');

    expect(statusOf($logbook))->toBe('submitted')
        ->and(fn () => review($logbook, $w->lecturer, null, '  '))->toThrow(DomainException::class, 'comment or choose');
});

it('sends a week back, keeps what was submitted and stays open until its author answers', function () {
    $w = logbookWorld();
    $logbook = handIn($w);
    $activity = Models\LogbookActivity::where('logbook_id', $logbook->id)->orderBy('activity_date')->first();

    expect(fn () => review($logbook, $w->lecturer, 'request_revision'))->toThrow(DomainException::class, 'what has to be revised');
    review($logbook, $w->lecturer, 'request_revision', 'Say what the API does', ['remarks' => [$activity->id => 'Which API?']]);
    expect(statusOf($logbook))->toBe('needs_revision');

    service()->updateActivity($activity->fresh(), ['description' => 'Built the login API', 'hours' => 2]);
    service()->submitWeek($logbook->fresh());
    Notification::assertSentTo($w->lecturer, LogbookResubmitted::class);

    expect($logbook->fresh()->version)->toBe(2)
        ->and(statusOf($logbook))->toBe('submitted')
        ->and($logbook->submissions()->where('version', 1)->first()->snapshot['activities'][0]['description'])->toBe('Built the API')
        ->and($logbook->submissions()->where('version', 2)->first()->snapshot['activities'][0]['description'])->toBe('Built the login API');

    // Everyone else approving does not override the open request.
    foreach ($w->reviewers->reject(fn ($u) => $u->is($w->lecturer)) as $lecturer) {
        review($logbook, $lecturer);
    }
    expect(statusOf($logbook))->toBe('submitted')->and(waitingFor($w->lecturer))->toBe(1);

    review($logbook, $w->lecturer);
    expect(statusOf($logbook))->toBe('verified')
        ->and($logbook->reviews()->where('decision', 'request_revision')->whereNull('resolved_at')->count())->toBe(0);
});

it('refuses a review of a version the lecturer has not seen', function () {
    $w = logbookWorld();
    $logbook = handIn($w);

    expect(fn () => review($logbook, $w->lecturer, 'approve', null, ['version' => 2]))->toThrow(DomainException::class, 'new version');
});

it('lets a lecturer change their own review until another follows', function () {
    $w = logbookWorld();
    $logbook = handIn($w);
    $review = review($logbook, $w->reviewers[0], 'request_revision', 'Too short');

    service()->updateReview($review->fresh(), ['decision' => null, 'comment' => 'Fine after all']);
    expect(statusOf($logbook))->toBe('submitted');

    $this->travel(1)->minutes();
    review($logbook, $w->reviewers[1]);
    expect(fn () => service()->updateReview($review->fresh(), ['comment' => 'x']))->toThrow(DomainException::class, 'no longer');
});

it('lets a coordinator close a request its author left unanswered', function () {
    $w = logbookWorld();
    $logbook = handIn($w);
    $request = review($logbook, $w->lecturer, 'request_revision', 'Too short');
    $url = route('logbooks.reviews.resolve', [$logbook, $request]);

    expect(fn () => service()->resolveRevision($request->fresh(), $w->lecturer))->toThrow(DomainException::class, 'not resubmitted');

    service()->submitWeek($logbook->fresh());
    $this->actingAs($w->coordinator)->post($url, ['reason' => 'On leave'])->assertSessionHasErrors('logbook');

    $this->travel(8)->days();
    $this->actingAs($w->coordinator)->post($url)->assertSessionHasErrors();
    $this->actingAs($w->coordinator)->post($url, ['reason' => 'On leave'])->assertSessionHasNoErrors();

    expect($request->fresh()->resolve_reason)->toBe('On leave')
        ->and($request->fresh()->resolved_by_id)->toBe($w->coordinator->id);
});

it('records who was expected to review and who missed the seven days', function () {
    $w = logbookWorld();
    $logbook = handIn($w);

    expect($logbook->expectations()->count())->toBe($w->reviewers->count());
    review($logbook, $w->reviewers[0]);

    Carbon::setTestNow(now()->addDays(8));
    $this->artisan('logbooks:mark-missed-reviews')->assertSuccessful();
    review($logbook, $w->reviewers[1]);

    $states = $logbook->expectations()->pluck('state', 'lecturer_id')->map->value;
    expect($states[$w->reviewers[0]->id])->toBe('reviewed_on_time')
        ->and($states[$w->reviewers[1]->id])->toBe('reviewed_late')
        ->and($states->except([$w->reviewers[0]->id, $w->reviewers[1]->id])->unique()->values()->all())
        ->toBe($w->reviewers->count() > 2 ? ['missed'] : []);
});

it('expects only the lecturers of the team\'s class', function () {
    $w = logbookWorld();
    $class3B = Models\ClassGroup::factory()->create([
        'study_program_id' => $w->programA->id, 'academic_term_id' => $w->term->id, 'name' => '3B',
    ]);
    $w->team->update(['class_group_id' => $w->classGroup->id]);
    $w->block->blockLecturers()->where('user_id', $w->lecturer2->id)->firstOrFail()->classGroups()->sync([$class3B->id]);
    app()->forgetScopedInstances();

    $logbook = handIn($w);

    expect($logbook->expectations()->pluck('lecturer_id'))->toContain($w->lecturer->id)->not->toContain($w->lecturer2->id);
});
