<?php

use App\Enums\ProjectVisibility;
use App\Models\Project;
use App\Models\ProjectShowcase;
use App\Services\ShowcaseService;
use App\Support\Like;

it('treats wildcard characters in a search as plain text', function () {
    foreach (['Laporan 100% selesai', 'Laporan 100 selesai', 'snake_case tool', 'snakeXcase tool', 'bang! Tool'] as $title) {
        $project = Project::factory()->create(['title' => $title, 'visibility' => ProjectVisibility::Public]);
        ProjectShowcase::factory()->create(['project_id' => $project->id]);
    }

    $titles = fn (string $search) => app(ShowcaseService::class)->browse(['search' => $search])
        ->getCollection()->pluck('title')->sort()->values()->all();

    expect($titles('100%'))->toBe(['Laporan 100% selesai'])
        ->and($titles('snake_'))->toBe(['snake_case tool'])
        ->and($titles('BANG!'))->toBe(['bang! Tool'])
        ->and($titles('\\'))->toBe([])
        ->and(Like::contains(Project::query(), 'title', '%')->count())->toBe(1);
});
