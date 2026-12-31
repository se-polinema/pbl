<?php

use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/../Authorization/world.php';

beforeEach(function () {
    Storage::fake('deliverables');
    Storage::fake('public');
});

it('stores deliverable files privately and serves them to permitted users only', function () {
    $w     = authWorld();
    $media = $w->deliverable->addMediaFromString('the report')->usingFileName('report.txt')->toMediaCollection('deliverable_files');
    $url   = route('deliverables.files.show', [$w->deliverable, $media->uuid]);

    expect($media->disk)->toBe('deliverables')
        ->and(config('filesystems.disks.deliverables.root'))->not->toStartWith(storage_path('app/public'))
        ->and(config('filesystems.disks.deliverables'))->not->toHaveKey('serve');
    Storage::disk('public')->assertDirectoryEmpty('/');

    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs($w->otherStudent)->get($url)->assertForbidden();

    $response = $this->actingAs($w->student)->get($url)->assertOk()->assertDownload('report.txt');
    expect($response->streamedContent())->toBe('the report');
});

it('also covers the files of a version', function () {
    $w       = authWorld();
    $version = $w->deliverable->versions()->create(['version' => 1, 'submitted_by_id' => $w->student->id]);
    $media   = $version->addMediaFromString('v1')->usingFileName('v1.txt')->toMediaCollection('version_files');

    expect($media->disk)->toBe('deliverables');
    $this->actingAs($w->lecturer)->get(route('deliverables.files.show', [$w->deliverable, $media->uuid]))->assertOk();
});

it('does not serve a file through another deliverable', function () {
    $w     = authWorld();
    $other = App\Models\Deliverable::factory()->create(['team_id' => $w->otherTeam->id, 'milestone_id' => $w->milestone->id]);
    $media = $other->addMediaFromString('theirs')->usingFileName('theirs.txt')->toMediaCollection('deliverable_files');

    $this->actingAs($w->student)->get(route('deliverables.files.show', [$w->deliverable, $media->uuid]))->assertNotFound();
});
