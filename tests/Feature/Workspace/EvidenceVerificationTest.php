<?php

use App\Enums\EvidenceType;
use App\Enums\EvidenceVerificationStatus;
use App\Enums\GitHost;
use App\Jobs\VerifyLogbookEvidence;
use App\Models\GitIdentity;
use App\Models\LogbookEvidence;
use App\Models\Repository;
use App\Services\Git\GitHubProvider;
use App\Services\Git\RepositoryUrl;
use App\Services\LogbookService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

require_once __DIR__.'/../Authorization/world.php';

function evidenceFor(object $w, string $url, ?string $token = null): LogbookEvidence
{
    Repository::create(['team_id' => $w->team->id, 'provider' => GitHost::Github, 'url' => $url, 'token' => $token]);

    return app(LogbookService::class)->addEvidence($w->activity, [
        'type' => EvidenceType::GitCommit, 'commit_hash' => str_repeat('a', 40),
    ]);
}

it('queues verification on submit and sends nothing during the request', function () {
    Queue::fake();
    Http::fake();
    // Submitting takes every working day of the week: this one is a holiday week except the recorded days.
    $w = authWorld();
    $monday = Carbon\CarbonImmutable::parse(($w->week)(2));
    $w->block->calendarExceptions()->create(['date_from' => $monday->addDays(2), 'date_to' => $monday->addDays(4), 'label' => 'Holiday']);
    evidenceFor($w, 'https://github.com/pbl/app');

    $this->actingAs($w->student)->post(route('logbooks.submit', $w->draftLogbook))->assertSessionHasNoErrors();

    Queue::assertPushed(VerifyLogbookEvidence::class, fn ($job) => $job instanceof ShouldQueue
        && $job->logbook->is($w->draftLogbook));
    Http::assertNothingSent();
});

it('verifies the commit when the job runs', function () {
    $w = authWorld();
    Http::fake(['api.github.com/repos/pbl/app/commits/*' => Http::response([
        'sha' => str_repeat('a', 40),
        'commit' => ['message' => 'm', 'author' => [
            'email' => $w->student->email, 'name' => 'S', 'date' => Carbon\CarbonImmutable::parse(($w->week)(2))->addHours(10)->toIso8601String(),
        ]],
    ])]);
    GitIdentity::create(['user_id' => $w->student->id, 'provider' => GitHost::Github, 'email' => $w->student->email]);
    $evidence = evidenceFor($w, 'https://github.com/pbl/app.git', 'repo-token');

    (new VerifyLogbookEvidence($w->draftLogbook))->handle(app(App\Services\EvidenceVerifier::class));

    expect($evidence->fresh()->verification_status)->toBe(EvidenceVerificationStatus::Verified);
    Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer repo-token'));
});

it('limits how long the provider may take', function () {
    $options = [];
    Http::fake(function ($request, $sent) use (&$options) {
        $options = $sent;

        return Http::response([], 404);
    });

    app(GitHubProvider::class)->getCommit('https://github.com/pbl/app', str_repeat('a', 40), 'token');

    expect($options['connect_timeout'])->toBe(5)->and($options['timeout'])->toBe(15);
});

it('never calls a provider with a foreign or crafted repository URL or hash', function (string $url, string $hash) {
    Http::fake();

    expect(app(GitHubProvider::class)->getCommit($url, $hash, 'repo-token'))->toBeNull();
    Http::assertNothingSent();
})->with(function () {
    $hash = str_repeat('a', 40);

    return [
        ['https://evil.example/a/b', $hash],
        ['https://github.com.evil.example/a/b', $hash],
        ['https://user@github.com/a/b', $hash],
        ['http://github.com/a/b', $hash],
        ['https://github.com:8443/a/b', $hash],
        ['https://github.com/a', $hash],
        ['https://github.com/a/b/c', $hash],
        ['https://github.com/../b', $hash],
        ['https://github.com/a/b?x=1', $hash],
        ['https://github.com/a/b%2F..', $hash],
        ['https://github.com/a/b', '../../../../user'],
    ];
});

it('accepts gitlab.com only for the gitlab provider', function () {
    expect(RepositoryUrl::parse('https://gitlab.com/group/app', GitHost::Gitlab)?->repository)->toBe('app')
        ->and(RepositoryUrl::parse('https://github.com/group/app', GitHost::Gitlab))->toBeNull()
        ->and(RepositoryUrl::parse('https://github.com/my-org/my_app.js/', GitHost::Github)?->owner)->toBe('my-org');
});

it('rejects a commit hash that is not hexadecimal', function () {
    $w = authWorld();

    $this->actingAs($w->student)->post(route('logbooks.evidence.store', [$w->draftLogbook, $w->activity]), [
        'type' => 'git_commit', 'commit_hash' => str_pad('../../../user', 40, 'a'),
    ])->assertSessionHasErrors('commit_hash');
});

it('encrypts the repository token and never serializes it', function () {
    $w = authWorld();
    evidenceFor($w, 'https://github.com/pbl/app', 'repo-token');
    $repository = Repository::sole();
    $stored     = DB::table('repositories')->value('token');

    expect($stored)->not->toContain('repo-token')
        ->and($repository->token)->toBe('repo-token')
        ->and($repository->toArray())->not->toHaveKey('token')
        ->and($repository->toJson())->not->toContain('repo-token')->not->toContain($stored);
});
