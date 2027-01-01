<?php

/* Whoever coordinates the block places a student into an active team, with a logged reason (D74). */

use App\Enums\BlockStatus;
use App\Enums\TeamStatus;
use App\Models;
use App\Services\TeamService;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;

require_once __DIR__.'/../Authorization/world.php';

beforeEach(function () {
    Notification::fake();
    config(['inertia.ssr.enabled' => false]);
    $this->w = authWorld();
    $this->w->team->update(['status' => TeamStatus::Active, 'class_group_id' => $this->w->classGroup->id, 'max_members' => 5]);
    $this->w->otherTeam->update(['class_group_id' => $this->w->classGroup->id, 'max_members' => 1]);
});

function place($test, Models\User $actor, array $data = [])
{
    app()->forgetScopedInstances();

    return $test->actingAs($actor)->post(route('teams.members.assign', $test->w->team), $data + [
        'user_id' => $test->w->freeStudent->id, 'reason' => 'Joined the class late',
    ]);
}

function placed($test): bool
{
    return $test->w->team->members()->where('user_id', $test->w->freeStudent->id)->exists();
}

function screen($test, Models\User $user, string $url): array
{
    app()->forgetScopedInstances();

    return json_decode(json_encode($test->actingAs($user)->get($url)->assertOk()->viewData('page')['props']), true);
}

it('lets whoever coordinates the block add a student with a reason, which is logged', function (string $actor) {
    place($this, $this->w->{$actor})->assertSessionHasNoErrors();

    expect(placed($this))->toBeTrue()
        ->and($this->w->team->fresh()->status)->toBe(TeamStatus::Active);

    $log = Activity::where('description', 'team member added')->sole();
    expect($log->causer_id)->toBe($this->w->{$actor}->id)
        ->and($log->subject_id)->toBe($this->w->team->id)
        ->and($log->properties->all())->toMatchArray(['user_id' => $this->w->freeStudent->id, 'reason' => 'Joined the class late']);
})->with(['coordinator', 'blockCoordinator']);

it('needs a reason', function (?string $reason) {
    place($this, $this->w->coordinator, ['reason' => $reason])->assertSessionHasErrors('reason');

    expect(placed($this))->toBeFalse()
        ->and(fn () => app(TeamService::class)->assignMember($this->w->team, $this->w->freeStudent, $this->w->coordinator, $reason))
        ->toThrow(DomainException::class);
})->with([null, '', '   ']);

it('is for nobody else', function (string $actor) {
    place($this, $this->w->{$actor})->assertForbidden();

    expect(placed($this))->toBeFalse()
        ->and(fn () => app(TeamService::class)->assignMember($this->w->team, $this->w->freeStudent, $this->w->{$actor}, 'x'))
        ->toThrow(DomainException::class);
})->with(['admin', 'lecturer', 'otherCoordinator', 'kaprodi', 'student']);

it('keeps students from joining an active team', function () {
    $this->actingAs($this->w->freeStudent)->post(route('teams.join', $this->w->team))->assertForbidden();
});

it('keeps completed teams and blocks closed', function (string $what) {
    $what === 'team'
        ? $this->w->team->update(['status' => TeamStatus::Completed])
        : $this->w->block->update(['status' => BlockStatus::Completed]);

    $response = place($this, $this->w->coordinator);

    expect($response->status() === 403 || session('errors') !== null)->toBeTrue()
        ->and(placed($this))->toBeFalse();
})->with(['team', 'block']);

it('keeps the class, one team per block and size rules', function (Closure $arrange) {
    $arrange($this->w);

    place($this, $this->w->coordinator)->assertSessionHasErrors('team');

    expect(Activity::where('description', 'team member added')->count())->toBe(0);
})->with([
    'another class' => [fn ($w) => Models\Enrollment::where('user_id', $w->freeStudent->id)->update(['class_group_id' => $w->emptyClassGroup->id])],
    'full team' => [fn ($w) => $w->team->update(['max_members' => 2])],
    'in another team' => [fn ($w) => $w->otherTeam->members()->create(['user_id' => $w->freeStudent->id, 'role' => 'member', 'joined_at' => now()])],
]);

it('offers the active team on the Approvals list, marked as needing a reason', function () {
    $student = collect(screen($this, $this->w->coordinator, route('approvals.index', ['type' => 'students']))['items'])->sole();

    expect($student['teams'])->toBe([['value' => $this->w->team->id, 'label' => 'Team T (2/5, active)', 'needsReason' => true]]);

    $this->w->team->update(['status' => TeamStatus::Completed]);
    app()->forgetScopedInstances();
    $student = collect(screen($this, $this->w->coordinator, route('approvals.index', ['type' => 'students']))['items'])->sole();
    expect($student['teams'])->toBe([]);
});

it('offers adding on the team page only to those who may', function () {
    $url = route('teams.show', $this->w->team);

    $props = screen($this, $this->w->coordinator, $url);
    expect($props['can']['assignMember'])->toBeTrue()
        ->and(array_column($props['candidates'], 'value'))->toBe([$this->w->freeStudent->id]);

    $props = screen($this, $this->w->lecturer, $url);
    expect($props['can']['assignMember'])->toBeFalse()->and($props['candidates'])->toBe([]);
});
