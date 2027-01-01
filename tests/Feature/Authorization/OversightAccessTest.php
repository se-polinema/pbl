<?php

/*
 * PRD-16 OVS-1 to OVS-6: what program coordinator, kaprodi, kajur and admin no
 * longer see or do, and what a lecturer of the block keeps. The role by action
 * denials are rows of matrix.php.
 */

use App\Enums\BlockStatus;
use App\Models;
use App\Services\LogbookService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

require_once __DIR__.'/world.php';
require_once __DIR__.'/matrix.php';

const LOGBOOK_MARKER = 'LogbookSecretMarker7f3a';

beforeEach(function () {
    Http::fake();
    config(['inertia.ssr.enabled' => false]);
});

/** Everything the response sends, with spreadsheets unpacked. */
function sentText($response): string
{
    $base = $response->baseResponse;

    if ($base instanceof StreamedResponse) {
        return (string) $response->streamedContent();
    }

    if (! $base instanceof BinaryFileResponse) {
        return $response->headers.$response->getContent();
    }

    $path = $base->getFile()->getPathname();
    $zip = new ZipArchive;

    if ($zip->open($path) !== true) {
        return $response->headers.file_get_contents($path);
    }

    $text = '';
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $text .= $zip->getFromIndex($i);
    }
    $zip->close();

    return $text;
}

/** A world where the marker went through the real logbook flow, notifications included. */
function markedWorld(): object
{
    $w = authWorld();

    // As in the demo data, the program coordinator is recorded as the block's coordinator.
    $w->block->update(['coordinator_id' => $w->coordinator->id]);
    $w->activity->update(['description' => LOGBOOK_MARKER]);
    $w->submittedActivity->update(['description' => LOGBOOK_MARKER]);
    $w->review->update(['comment' => LOGBOOK_MARKER]);
    $w->mark->update(['note' => LOGBOOK_MARKER]);

    // A week through the real flow, with the other working days out of the calendar.
    $monday = Carbon\CarbonImmutable::parse(($w->week)(6));
    $w->block->calendarExceptions()->create(['date_from' => $monday->addDay(), 'date_to' => $monday->addDays(4), 'label' => 'Holiday']);
    $service = app(LogbookService::class);
    $activity = $service->addActivity($w->team, $w->student, ['activity_date' => $monday->toDateString(), 'description' => LOGBOOK_MARKER, 'hours' => 2]);
    $service->addEvidence($activity, ['type' => 'url', 'ref' => 'https://example.test/'.LOGBOOK_MARKER]);
    $logbook = $service->submitWeek($activity->logbook);
    $service->addReview($logbook, $w->lecturer, ['decision' => 'request_revision', 'comment' => LOGBOOK_MARKER, 'remarks' => [$activity->id => LOGBOOK_MARKER]]);

    return $w;
}

/** @return array<string, mixed> */
function oversightProps($test, Models\User $user, string $url): array
{
    app()->forgetScopedInstances();
    $props = null;

    $test->actingAs($user)->get($url)->assertOk()->assertInertia(function (AssertableInertia $page) use (&$props) {
        $props = $page->toArray()['props'];
    });

    return $props;
}

it('sends no logbook text to program coordinator, kaprodi, kajur or admin', function (string $actor, bool $completed) {
    $w = markedWorld();

    if ($completed) {
        $w->block->update(['status' => BlockStatus::Completed]);
    }

    $selfScoped = [
        'dashboard' => ['method' => 'GET', 'url' => fn () => route('dashboard')],
        'notifications.index' => ['method' => 'GET', 'url' => fn () => route('notifications.index')],
        'profile.edit' => ['method' => 'GET', 'url' => fn () => route('profile.edit')],
    ];
    $leaks = [];

    foreach (authorizationMatrix() + $selfScoped as $case => $row) {
        DB::beginTransaction();

        try {
            if ($case === 'deliverables.files.show') {
                $row['before']($w);
            }

            $response = requestAs($this, $w->{$actor}, $row['method'], $row['url']($w), isset($row['data']) ? $row['data']($w) : []);

            if (str_contains(sentText($response), LOGBOOK_MARKER)) {
                $leaks[] = $case;
            }
        } finally {
            DB::rollBack();
        }
    }

    expect($leaks)->toBe([]);
})->with(['coordinator', 'kaprodi', 'kajur', 'admin'])->with(['running block' => false, 'completed block' => true]);

it('does find the logbook text in what a block lecturer receives', function () {
    $w = markedWorld();

    foreach ([route('logbooks.index', ['team' => $w->team, 'member' => $w->student->id, 'week' => ($w->week)(6)]), route('reports.logbook', $w->team)] as $url) {
        expect(sentText(requestAs($this, $w->lecturer, 'GET', $url)))->toContain(LOGBOOK_MARKER);
    }
});

it('lets a head or program coordinator who also lectures the block keep the lecturer rights', function (string $actor) {
    $w = authWorld();
    $user = $w->{$actor};
    $user->assignRole('lecturer');
    $w->block->blockLecturers()->create(['user_id' => $user->id, 'course_id' => $w->course->id, 'is_coordinator' => false]);

    foreach (['logbooks.index', 'reports.logbook', 'contributions.show'] as $route) {
        expect(requestAs($this, $user, 'GET', route($route, $w->team))->getStatusCode())->toBe(200, $route);
    }
    expect(requestAs($this, $user, 'GET', route('reports.grades', $w->block))->getStatusCode())->toBe(200)
        ->and(requestAs($this, $user, 'POST', route('deliverables.accept', $w->deliverable))->getStatusCode())->toBe(302)
        ->and(requestAs($this, $user, 'POST', route('logbooks.reviews.store', $w->submittedLogbook), ['version' => 1, 'decision' => 'approve'])->getStatusCode())->toBe(302);
})->with(['coordinator', 'kaprodi']);

it('gives the verdict to a block coordinator recorded on the block only', function () {
    $w = authWorld();
    $w->block->update(['coordinator_id' => $w->lecturer->id]);
    $url = route('defense.verdict', $w->defense);

    expect(requestAs($this, $w->lecturer, 'POST', $url, ['verdict' => 'pass'])->getStatusCode())->toBe(302);

    // A program coordinator recorded the same way is not a lecturer.
    $w->block->update(['coordinator_id' => $w->coordinator->id]);
    expect(requestAs($this, $w->coordinator, 'POST', $url, ['verdict' => 'pass'])->getStatusCode())->toBe(403);
});

it('offers the grade and logbook downloads only to those who may use them', function (string $actor, bool $running, bool $completed, bool $logbook) {
    $w = authWorld();
    $url = route('reports.index', $w->block);

    expect(oversightProps($this, $w->{$actor}, $url)['can'])->toBe(['grades' => $running, 'logbook' => $logbook]);

    $w->block->update(['status' => BlockStatus::Completed]);
    expect(oversightProps($this, $w->{$actor}, $url)['can'])->toBe(['grades' => $completed, 'logbook' => $logbook]);
})->with([
    'program coordinator' => ['coordinator', false, true, false],
    'kaprodi' => ['kaprodi', false, true, false],
    'kajur' => ['kajur', false, true, false],
    'admin' => ['admin', true, true, false],
    'block lecturer' => ['lecturer', true, true, true],
]);

it('counts no review work for a program coordinator recorded as block coordinator', function () {
    $w = authWorld();
    $w->block->update(['coordinator_id' => $w->coordinator->id]);
    $w->deliverable->update(['status' => 'under_review']);

    $counts = oversightProps($this, $w->coordinator, route('dashboard'))['approver'];

    expect($counts['logbooksToVerify'])->toBe(0)
        ->and($counts['deliverablesUnderReview'])->toBe(0)
        ->and($counts['gatesToApprove'])->toBe(1)
        ->and(oversightProps($this, $w->lecturer, route('dashboard'))['approver']['logbooksToVerify'])->toBe(1);
});
