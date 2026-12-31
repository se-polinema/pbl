<?php

use App\Models\OriginalityCheck;
use App\Models\ProjectShowcase;

require_once __DIR__.'/../Authorization/world.php';

it('publishes only https cover images', function (string $url) {
    $w = authWorld();

    $this->actingAs($w->coordinator)
        ->post(route('showcase.publish', $w->project), ['cover_image_url' => $url])
        ->assertSessionHasErrors('cover_image_url');

    expect(ProjectShowcase::count())->toBe(0);
})->with([
    'javascript:alert(1)', 'data:text/html,<script>alert(1)</script>', 'http://example.test/a.png',
    '//example.test/a.png', 'https:/example.test', 'ftp://example.test/a.png',
]);

it('accepts an https cover image and a well formed story', function () {
    $w     = authWorld();
    $story = ['problem' => 'p', 'solution' => 's', 'impact' => 'i', 'tech_stack' => ['Laravel']];

    $this->actingAs($w->coordinator)
        ->post(route('showcase.publish', $w->project), ['cover_image_url' => 'https://example.test/a.png', 'story' => $story])
        ->assertSessionHasNoErrors();

    expect(ProjectShowcase::sole()->story)->toBe($story)
        ->and(ProjectShowcase::sole()->cover_image_url)->toBe('https://example.test/a.png');
});

it('rejects a story outside the schema', function (array $story, string $error) {
    $w = authWorld();

    $this->actingAs($w->coordinator)->post(route('showcase.publish', $w->project), ['story' => $story])
        ->assertSessionHasErrors($error);
})->with([
    'unknown key'    => [['html' => '<b>x</b>'], 'story'],
    'too long'       => [['problem' => str_repeat('a', 5001)], 'story.problem'],
    'too many items' => [['tech_stack' => array_fill(0, 21, 'x')], 'story.tech_stack'],
    'nested item'    => [['tech_stack' => [['x']]], 'story.tech_stack.0'],
]);

it('never stores a report link that is not https', function () {
    $check = OriginalityCheck::factory()->create(['report_url' => 'javascript:alert(1)']);
    expect($check->fresh()->report_url)->toBeNull();

    $check->update(['report_url' => 'https://reports.example.test/1']);
    expect($check->fresh()->report_url)->toBe('https://reports.example.test/1');

    $check->update(['report_url' => 'JavaScript://x%0aalert(1)']);
    expect($check->fresh()->report_url)->toBeNull();
});

it('renders stored links through the safe helper', function () {
    foreach ([
        'Pages/Originality/Show.vue' => 'safeHref(latest.report_url)',
        'Pages/Public/Showcase/ProjectPage.vue' => 'safeHref(props.project.showcase?.cover_image_url)',
        'Pages/Public/Showcase/Browse.vue' => 'safeHref(project.showcase.cover_image_url)',
        'Components/Showcase/ProjectCard.vue' => 'safeHref(project.showcase?.cover_image_url)',
    ] as $file => $call) {
        expect(file_get_contents(resource_path('js/'.$file)))->toContain($call);
    }
});
