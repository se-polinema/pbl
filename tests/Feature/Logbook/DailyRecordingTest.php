<?php

/* Recording per day and submitting per week (PRD-14, LOG-1 to LOG-20). */

use App\Enums\BlockStatus;
use App\Models;
use App\Services\ContributionService;

require_once __DIR__.'/world.php';

beforeEach(fn () => freezeLogbookDay());
afterEach(fn () => \Carbon\Carbon::setTestNow());

it('keeps one logbook per student and week, with the hours of its days', function () {
    $w = logbookWorld();
    $first = record($w, dayOf(4, 0), 3);
    record($w, dayOf(4, 0), 1.5);
    record($w, dayOf(4, 1), 2);

    expect(Models\Logbook::count())->toBe(1)
        ->and($first->logbook->week_start->toDateString())->toBe(dayOf(4))
        ->and($first->logbook->milestone_id)->not->toBeNull()
        ->and((float) Models\LogbookActivity::sum('hours'))->toBe(6.5)
        ->and(statusOf($first->logbook))->toBe('draft');
});

it('holds at most the daily cap of hours, which a coordinator can change', function () {
    $w = logbookWorld();
    $activity = record($w, dayOf(4, 0), 10);

    expect(fn () => record($w, dayOf(4, 0), 2.5))->toThrow(DomainException::class, 'at most 12 hours');
    record($w, dayOf(4, 0), 2);
    // An entry does not count against itself when it is changed.
    service()->updateActivity($activity->fresh(), ['description' => 'b', 'hours' => 10]);

    $w->block->update(['logbook_settings' => ['daily_cap' => 4]]);
    $w->team->unsetRelations();
    expect(fn () => record($w, dayOf(4, 1), 5))->toThrow(DomainException::class, 'at most 4 hours');
});

it('refuses days that have not come and days outside the block', function () {
    $w = logbookWorld();

    expect(fn () => record($w, dayOf(4, 4)))->toThrow(DomainException::class, 'not come yet')
        ->and(fn () => record($w, '2026-09-18'))->toThrow(DomainException::class, 'outside the block')
        ->and(fn () => record($w, dayOf(4), 1, $w->outsider))->toThrow(DomainException::class, 'not a member')
        ->and(Models\Logbook::count())->toBe(0);
});

it('keeps a day either with activities or marked as without PBL activity', function () {
    $w = logbookWorld();
    $mark = service()->markDay($w->team, $w->student, ['mark_date' => dayOf(4), 'reason' => 'sick']);

    expect(fn () => service()->markDay($w->team, $w->student, ['mark_date' => dayOf(4, 1), 'reason' => 'other']))
        ->toThrow(DomainException::class, 'note');

    // Recording on a marked day replaces the mark.
    record($w, dayOf(4));
    expect(Models\LogbookDayMark::find($mark->id))->toBeNull()
        ->and(fn () => service()->markDay($w->team, $w->student, ['mark_date' => dayOf(4), 'reason' => 'sick']))
        ->toThrow(DomainException::class, 'has activities');
});

it('flags what is recorded after the late threshold', function () {
    $w = logbookWorld();

    // Today is Thursday; Tuesday is two days back, Monday three.
    expect(record($w, dayOf(4, 1))->only(['is_late', 'late_days']))->toBe(['is_late' => false, 'late_days' => 0])
        ->and(record($w, dayOf(4, 0))->only(['is_late', 'late_days']))->toBe(['is_late' => true, 'late_days' => 1])
        ->and(service()->markDay($w->team, $w->student, ['mark_date' => dayOf(3), 'reason' => 'leave'])->late_days)->toBe(8);
});

it('submits a week only when every working day is recorded or marked, without asking for evidence', function () {
    $w = logbookWorld();
    $logbook = record($w, dayOf(3, 0))->logbook;

    expect(fn () => service()->submitWeek($logbook))->toThrow(DomainException::class, 'Tue 6 Oct, Wed 7 Oct, Thu 8 Oct, Fri 9 Oct');

    service()->markDay($w->team, $w->student, ['mark_date' => dayOf(3, 1), 'reason' => 'full_class_day']);
    record($w, dayOf(3, 2));
    record($w, dayOf(3, 3));
    record($w, dayOf(3, 4));
    service()->submitWeek($logbook);

    // The week ended on Sunday and was due on Monday; today is the Thursday after.
    expect($logbook->fresh()->only(['version', 'is_late', 'late_days']))->toBe(['version' => 1, 'is_late' => true, 'late_days' => 3])
        ->and(statusOf($logbook))->toBe('submitted')
        ->and(fn () => record($w, dayOf(3, 0)))->toThrow(DomainException::class, 'submitted')
        ->and(fn () => service()->submitWeek($logbook))->toThrow(DomainException::class, 'submitted');
});

it('needs nothing on days the coordinator marked as without scheduled activity', function () {
    $w = logbookWorld();
    $this->actingAs($w->coordinator)->post(route('logbook-weeks.exceptions.store', $w->block), [
        'date_from' => dayOf(3, 1), 'date_to' => dayOf(3, 4), 'label' => 'Midterm examinations',
    ])->assertSessionHasNoErrors();
    $w->team->unsetRelations();

    expect(statusOf(service()->submitWeek(record($w, dayOf(3, 0))->logbook)))->toBe('submitted');
});

it('closes the weeks when the block is graded, until a coordinator reopens one', function () {
    $w = logbookWorld();
    $logbook = record($w, dayOf(3, 0))->logbook;
    $w->block->update(['status' => BlockStatus::Grading]);
    $w->team->unsetRelations();

    expect(fn () => record($w, dayOf(3, 1)))->toThrow(DomainException::class, 'reopen');

    $this->actingAs($w->coordinator)->post(route('logbooks.reopen', $w->team), [
        'user_id' => $w->student->id, 'week_start' => dayOf(3), 'reason' => 'Hospital stay',
    ])->assertSessionHasNoErrors();

    record($w, dayOf(3, 1));
    expect($logbook->fresh()->reopen_reason)->toBe('Hospital stay');
});

it('counts hours of submitted and verified weeks only', function () {
    $w = logbookWorld();
    handIn($w, 2);
    record($w, dayOf(4), 5);

    app(ContributionService::class)->recompute($w->team);

    expect((float) Models\Contribution::where('team_id', $w->team->id)->where('user_id', $w->student->id)
        ->where('scope', 'overall')->value('logbook_hours'))->toBe(10.0);
});

it('shows the author every week of the block with its status, and the days of one week', function () {
    $w = logbookWorld();
    handIn($w, 2);
    record($w, dayOf(4), 2);

    $page = pageOf($this, $w->student, route('logbooks.index', $w->team));

    expect($page['strip'])->toHaveCount(16)
        ->and(array_column(array_slice($page['strip'], 0, 4), 'status'))->toBe(['empty', 'submitted', 'empty', 'draft'])
        ->and($page['week']['number'])->toBe(4)
        ->and($page['week']['days'][0]['activities'][0]['description'])->toBe('Built the API')
        ->and($page['week']['missing'])->toHaveCount(4)
        ->and($page['can']['record'])->toBeTrue();
});

it('gives a lecturer the hours of every member, on time and late', function () {
    $w = logbookWorld();
    handIn($w, 2);

    $row = collect(pageOf($this, $w->lecturer, route('logbooks.index', $w->team))['summary'])->firstWhere('id', $w->student->id);

    expect((float) $row['hours'])->toBe(10.0)
        ->and((float) $row['lateHours'])->toBe(10.0)
        ->and($row['weeksSubmitted'])->toBe(1)
        ->and($row['weeksMissing'])->toBe(2);
});

it('gives the coordinator statuses and coverage but no text', function () {
    $w = logbookWorld();
    $logbook = handIn($w, 2);
    review($logbook, $w->lecturer, 'request_revision', 'SecretComment');

    $page = pageOf($this, $w->coordinator, route('logbook-weeks.show', ['pblBlock' => $w->block, 'team' => $w->team->id]));
    $member = collect($page['members'])->firstWhere('id', $w->student->id);

    expect($member['weeks'][1]['status'])->toBe('needs_revision')
        ->and($member['weeks'][1]['coverage'])->toBe(['reviewed' => 1, 'expected' => $w->reviewers->count()])
        ->and(json_encode($page))->not->toContain('Built the API')->not->toContain('SecretComment');
});
