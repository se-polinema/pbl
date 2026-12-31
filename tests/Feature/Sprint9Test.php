<?php

use App\Enums\CommentStatus;
use App\Enums\ProjectStatus;
use App\Enums\ProjectVisibility;
use App\Models\Project;
use App\Models\ProjectClap;
use App\Models\ProjectComment;
use App\Models\ProjectFollow;
use App\Models\ProjectShowcase;
use App\Models\User;
use App\Services\ShowcaseService;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

// ── Helpers ──────────────────────────────────────────────────────────────────

function makePublicProject(): Project
{
    $block   = \App\Models\PblBlock::factory()->create();
    $project = Project::factory()->create([
        'pbl_block_id' => $block->id,
        'status'       => ProjectStatus::Completed,
        'visibility'   => ProjectVisibility::Public,
    ]);
    ProjectShowcase::factory()->create([
        'project_id' => $project->id,
        'clap_count' => 0,
        'view_count' => 0,
    ]);
    return $project;
}

// ── ShowcaseService unit tests ────────────────────────────────────────────────

test('publish sets visibility to public and creates showcase', function () {
    $block   = \App\Models\PblBlock::factory()->create();
    $project = Project::factory()->create([
        'pbl_block_id' => $block->id,
        'status'       => ProjectStatus::Completed,
        'visibility'   => ProjectVisibility::Private,
    ]);

    $service   = app(ShowcaseService::class);
    $showcase  = $service->publish($project, ['tagline' => 'Great project']);

    expect($project->fresh()->visibility)->toBe(ProjectVisibility::Public)
        ->and($showcase->tagline)->toBe('Great project')
        ->and($showcase->published_at)->not->toBeNull();
});

test('publish throws for draft project', function () {
    $block   = \App\Models\PblBlock::factory()->create();
    $project = Project::factory()->create([
        'pbl_block_id' => $block->id,
        'status'       => ProjectStatus::Draft,
        'visibility'   => ProjectVisibility::Private,
    ]);

    $service = app(ShowcaseService::class);
    expect(fn() => $service->publish($project))->toThrow(\DomainException::class);
});

test('feature sets visibility to featured and records feature_order', function () {
    $project = makePublicProject();

    $service = app(ShowcaseService::class);
    $service->feature($project, 2);

    expect($project->fresh()->visibility)->toBe(ProjectVisibility::Featured)
        ->and($project->showcase()->first()->feature_order)->toBe(2)
        ->and($project->showcase()->first()->featured_at)->not->toBeNull();
});

test('feature throws for private project', function () {
    $block   = \App\Models\PblBlock::factory()->create();
    $project = Project::factory()->create([
        'pbl_block_id' => $block->id,
        'status'       => ProjectStatus::Completed,
        'visibility'   => ProjectVisibility::Private,
    ]);

    $service = app(ShowcaseService::class);
    expect(fn() => $service->feature($project))->toThrow(\DomainException::class);
});

test('unfeature resets to public and clears featured_at', function () {
    $project  = makePublicProject();
    $service  = app(ShowcaseService::class);
    $service->feature($project, 1);

    $service->unfeature($project);

    expect($project->fresh()->visibility)->toBe(ProjectVisibility::Public)
        ->and($project->showcase()->first()->featured_at)->toBeNull()
        ->and($project->showcase()->first()->feature_order)->toBeNull();
});

test('clap increments counts and returns per-ip count', function () {
    $project = makePublicProject();
    $service = app(ShowcaseService::class);

    $count1 = $service->clap($project, '192.168.1.1');
    $count2 = $service->clap($project, '192.168.1.1');

    expect($count1)->toBe(1)
        ->and($count2)->toBe(2)
        ->and($project->showcase()->first()->clap_count)->toBe(2);
});

test('clap from different IPs both increment total', function () {
    $project = makePublicProject();
    $service = app(ShowcaseService::class);

    $service->clap($project, '10.0.0.1');
    $service->clap($project, '10.0.0.2');

    expect($project->showcase()->first()->clap_count)->toBe(2);
});

test('clap throws for private project', function () {
    $block   = \App\Models\PblBlock::factory()->create();
    $project = Project::factory()->create([
        'pbl_block_id' => $block->id,
        'status'       => ProjectStatus::Completed,
        'visibility'   => ProjectVisibility::Private,
    ]);

    $service = app(ShowcaseService::class);
    expect(fn() => $service->clap($project, '1.2.3.4'))->toThrow(\DomainException::class);
});

test('submit comment creates pending record', function () {
    $project = makePublicProject();
    $service = app(ShowcaseService::class);

    $comment = $service->submitComment($project, 'Great work!', 'Alice');

    expect($comment->status)->toBe(CommentStatus::Pending)
        ->and($comment->visitor_name)->toBe('Alice')
        ->and($comment->body)->toBe('Great work!');
});

test('approve and reject comment update status', function () {
    $project = makePublicProject();
    $service = app(ShowcaseService::class);
    $comment = $service->submitComment($project, 'Hello');

    $approved = $service->approveComment($comment);
    expect($approved->status)->toBe(CommentStatus::Approved)
        ->and($approved->moderated_at)->not->toBeNull();

    $comment2 = $service->submitComment($project, 'Spam');
    $rejected = $service->rejectComment($comment2);
    expect($rejected->status)->toBe(CommentStatus::Rejected);
});

test('follow and unfollow work correctly', function () {
    $project = makePublicProject();
    $user    = User::factory()->create();
    $service = app(ShowcaseService::class);

    $service->follow($project, $user);
    expect(ProjectFollow::where(['user_id' => $user->id, 'project_id' => $project->id])->exists())->toBeTrue();

    $service->unfollow($project, $user);
    expect(ProjectFollow::where(['user_id' => $user->id, 'project_id' => $project->id])->exists())->toBeFalse();
});

test('follow throws for private project', function () {
    $block   = \App\Models\PblBlock::factory()->create();
    $project = Project::factory()->create([
        'pbl_block_id' => $block->id,
        'status'       => ProjectStatus::Completed,
        'visibility'   => ProjectVisibility::Private,
    ]);
    $user    = User::factory()->create();
    $service = app(ShowcaseService::class);

    expect(fn() => $service->follow($project, $user))->toThrow(\DomainException::class);
});

test('stats returns aggregate counts', function () {
    makePublicProject();

    $service = app(ShowcaseService::class);
    $stats   = $service->stats();

    expect($stats['total_projects'])->toBeGreaterThanOrEqual(1)
        ->and($stats)->toHaveKeys(['total_projects', 'total_claps', 'total_views']);
});

// ── HTTP layer (Inertia JSON mode: send version header to avoid 409) ──────────

function inertiaHeaders(): array
{
    $manifest = public_path('build/manifest.json');
    $version  = file_exists($manifest) ? hash_file('xxh128', $manifest) : '';
    return ['X-Inertia' => 'true', 'X-Inertia-Version' => $version];
}

test('showcase home is accessible without auth', function () {
    $this->withHeaders(inertiaHeaders())->get('/')->assertStatus(200);
});

test('showcase browse is accessible without auth', function () {
    $this->withHeaders(inertiaHeaders())->get('/showcase')->assertStatus(200);
});

test('showcase project page shows published project', function () {
    $project = makePublicProject();
    $this->withHeaders(inertiaHeaders())->get('/showcase/' . $project->slug)->assertStatus(200);
});

test('showcase project page 404 for private project', function () {
    $block   = \App\Models\PblBlock::factory()->create();
    $project = Project::factory()->create([
        'pbl_block_id' => $block->id,
        'status'       => ProjectStatus::Completed,
        'visibility'   => ProjectVisibility::Private,
    ]);
    $this->withHeaders(inertiaHeaders())->get('/showcase/' . $project->slug)->assertStatus(404);
});
