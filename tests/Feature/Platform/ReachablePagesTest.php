<?php

/*
 * A page nobody links to cannot be found by clicking, as the logbook could not.
 * Every page route therefore has a link somewhere, or is listed below.
 */

use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

/** Pages reached without a link, and those whose links are still to be built. */
const REACHED_OTHERWISE = [
    // Redirects of the sign-in, password and verification flows, and the OAuth provider.
    'auth.google.callback', 'auth.google.demo', 'password.reset', 'password.confirm', 'verification.notice', 'verification.verify',
];

/**
 * No menu or page leads to these yet: the analytics and reports pages of
 * coordinator, heads and admin, rubrics, teaching evaluation, and the download
 * of deliverable files, which have no upload form before PRD-11.
 */
const NOT_LINKED_YET = [
    'analytics.block', 'analytics.program', 'analytics.department', 'reports.index',
    'rubrics.index', 'teaching-evaluations.index', 'deliverables.files.show',
];

it('has a link to every page', function () {
    $pages = collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RoutingRoute $route) => in_array('GET', $route->methods(), true)
            && $route->getName() !== null
            && str_starts_with($route->getActionName(), 'App\\Http\\Controllers\\'))
        ->map(fn (RoutingRoute $route) => $route->getName())->values();

    // Links of the front end, and the hrefs the server builds for a page.
    $sources = collect(Illuminate\Support\Facades\File::allFiles(resource_path('js')))
        ->reject(fn ($file) => str_ends_with($file->getFilename(), '.test.js'))
        ->map(fn ($file) => $file->getContents())
        ->merge(array_map(file_get_contents(...), [
            app_path('Support/TeamHub.php'),
            app_path('Http/Controllers/MilestoneController.php'),
            app_path('Http/Controllers/ReviewQueueController.php'),
            app_path('Services/ApprovalQueue.php'),
        ]))->implode("\n");

    $linked = fn (string $name) => preg_match('/(?:route\(\s*|routeName:\s*|\[\'[\w ]+\',\s*)[\'"]'.preg_quote($name, '/').'[\'"]/', $sources) === 1;
    $unlinked = $pages->reject($linked)->diff(REACHED_OTHERWISE)->values()->all();

    expect($pages)->toContain('logbooks.index')
        ->and(array_values(array_diff($unlinked, NOT_LINKED_YET)))->toBe([])
        // A page that gained a link leaves the list, so the list only shrinks.
        ->and(array_values(array_intersect(NOT_LINKED_YET, $pages->filter($linked)->all())))->toBe([]);
});
