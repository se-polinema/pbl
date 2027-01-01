<?php

use App\Models;
use App\Services\LogbookService;
use App\Support\Access\Scope;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;

require_once __DIR__.'/../Authorization/world.php';

/** Thursday of the fourth week; week 1 starts with the term on Monday 21 September. */
const TODAY = '2026-10-15';

/** Each file calls this: a hook written here would bind to the first file only. */
function freezeLogbookDay(): void
{
    Notification::fake();
    config(['inertia.ssr.enabled' => false]);
    Carbon::setTestNow(TODAY.' 12:00:00');
}

function logbookWorld(): object
{
    $w = authWorld();
    $w->term->update(['start_date' => '2026-09-21', 'end_date' => '2027-01-31']);
    $w->template->update(['total_weeks' => 16]);
    Models\Logbook::query()->forceDelete();
    $w->block->unsetRelations();
    $w->team->unsetRelations();
    $w->reviewers = app(Scope::class)->reviewersOf($w->team)->values();

    return $w;
}

function service(): LogbookService
{
    return app(LogbookService::class);
}

/** A weekday of a week, as 'Y-m-d'. */
function dayOf(int $week, int $weekday = 0): string
{
    return CarbonImmutable::parse('2026-09-21')->addWeeks($week - 1)->addDays($weekday)->toDateString();
}

function record(object $w, string $date, float $hours = 2, ?Models\User $student = null): Models\LogbookActivity
{
    return service()->addActivity($w->team, $student ?? $w->student, [
        'activity_date' => $date, 'description' => 'Built the API', 'hours' => $hours,
    ]);
}

/** A whole week recorded and handed in. */
function handIn(object $w, int $week = 3, ?Models\User $student = null): Models\Logbook
{
    $activities = array_map(fn (int $day) => record($w, dayOf($week, $day), 2, $student), range(0, 4));

    return service()->submitWeek($activities[0]->logbook)->fresh();
}

function review(Models\Logbook $logbook, Models\User $lecturer, ?string $decision = 'approve', ?string $comment = null, array $data = []): Models\LogbookReview
{
    return service()->addReview($logbook->fresh(), $lecturer, $data + ['decision' => $decision, 'comment' => $comment]);
}

function statusOf(Models\Logbook $logbook): string
{
    return $logbook->fresh()->status->value;
}

function pageOf($test, Models\User $user, string $url): array
{
    app()->forgetScopedInstances();

    return json_decode(json_encode($test->actingAs($user)->get($url)->assertOk()->viewData('page')['props']), true);
}
