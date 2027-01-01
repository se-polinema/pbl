<?php

/*
 * AUTH-2 and AUTH-3: an authenticated route either calls a policy (and has a row
 * in the matrix) or is listed below as self-scoped.
 */

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

require_once __DIR__.'/world.php';
require_once __DIR__.'/matrix.php';

/** Routes that only ever touch the signed-in user's own data. */
const SELF_SCOPED = [
    'dashboard', 'semester.update',
    // Redirect to the signed-in student's own team.
    'my.team', 'my.logbook', 'my.tasks',
    // The signed-in user's own classes, teams and work.
    'my.history',
    'profile.edit', 'profile.update', 'profile.destroy',
    'notifications.index', 'notifications.read', 'notifications.read-all',
    'projects.follow', 'projects.unfollow',
    // Any signed-in user may comment on a public project; the comment is moderated (D20).
    'showcase.comments.store',
    // Account routes from routes/auth.php.
    'verification.notice', 'verification.verify', 'verification.send',
    'password.confirm', 'password.update', 'logout',
    // Unnamed POST confirm-password.
    'POST confirm-password',
];

function routeKey(RoutingRoute $route): string
{
    return $route->getName() ?? $route->methods()[0].' '.$route->uri();
}

/** @return list<RoutingRoute> */
function authenticatedRoutes(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RoutingRoute $route) => in_array('auth', $route->gatherMiddleware(), true))
        ->values()->all();
}

function methodSource(ReflectionMethod $method): string
{
    return implode('', array_slice(
        file($method->getFileName()),
        $method->getStartLine() - 1,
        $method->getEndLine() - $method->getStartLine() + 1,
    ));
}

/** Whether the action calls a gate itself or through its form request. */
function callsPolicy(RoutingRoute $route): bool
{
    if (! str_contains($route->getActionName(), '@')) {
        return false;
    }

    [$class, $name] = explode('@', $route->getActionName());
    $method = new ReflectionMethod($class, $name);

    if (str_contains(methodSource($method), 'Gate::authorize(')) {
        return true;
    }

    foreach ($method->getParameters() as $parameter) {
        $type = $parameter->getType()?->getName();

        if ($type && is_subclass_of($type, FormRequest::class) && method_exists($type, 'authorize')
            && str_contains(methodSource(new ReflectionMethod($type, 'authorize')), '->can(')) {
            return true;
        }
    }

    return false;
}

/** @return list<string> */
function unprotectedRoutes(): array
{
    return collect(authenticatedRoutes())
        ->reject(fn ($route) => in_array(routeKey($route), SELF_SCOPED, true) || callsPolicy($route))
        ->map(routeKey(...))->values()->all();
}

it('leaves no authenticated route without a policy call', function () {
    expect(authenticatedRoutes())->not->toBeEmpty()
        ->and(unprotectedRoutes())->toBe([]);
});

it('flags a new route that has no policy call', function () {
    Route::middleware(['web', 'auth'])->get('/unprotected-probe', [App\Http\Controllers\NotificationController::class, 'index'])
        ->name('probe');

    expect(unprotectedRoutes())->toBe(['probe']);
});

it('has a matrix row for every protected route', function () {
    $tested = collect(array_keys(authorizationMatrix()))->map(fn ($key) => explode('#', $key)[0])->unique();

    $missing = collect(authenticatedRoutes())->map(routeKey(...))
        ->reject(fn ($key) => in_array($key, SELF_SCOPED, true))
        ->diff($tested)->values()->all();

    expect($missing)->toBe([]);
});

it('puts role middleware on staff and admin routes', function () {
    $staff = 'role:lecturer|program_coordinator|kaprodi|kajur|admin';
    $middleware = collect(authenticatedRoutes())->mapWithKeys(fn ($route) => [routeKey($route) => $route->gatherMiddleware()]);

    $staffRoutes = [
        'approvals.index', 'review.index', 'classes.index', 'classes.store', 'classes.update', 'classes.destroy',
        'blocks.create', 'blocks.store', 'blocks.enroll', 'blocks.clone', 'blocks.lecturers.classes', 'blocks.enroll-class',
        'classes.rollup', 'classes.rollup.store', 'classes.upload', 'classes.upload.preview', 'classes.upload.store',
        'classes.show', 'classes.students.store', 'classes.students.destroy', 'classes.students.status', 'students.import', 'students.import.post',
        'proposals.approve', 'proposals.reject', 'proposals.revision', 'teams.members.assign', 'milestones.open', 'milestones.close',
        'milestone-gates.approve', 'milestone-gates.reject', 'milestones.feedback.add', 'consultations.hold',
        'logbooks.reviews.store', 'logbooks.reviews.update', 'logbooks.reviews.resolve', 'logbooks.reopen',
        'logbook-weeks.show', 'logbook-weeks.settings', 'logbook-weeks.exceptions.store', 'logbook-weeks.exceptions.destroy',
        'deliverables.revision', 'deliverables.accept', 'deliverables.reject',
        'rubrics.store', 'rubrics.update', 'assessments.store', 'contributions.recalculate',
        'analytics.block', 'analytics.program', 'analytics.department',
        'defense.schedule', 'defense.score', 'defense.verdict', 'expo.industry-feedback',
        'obe-reports.show', 'obe-reports.generate', 'obe-reports.finalize',
        'reports.index', 'reports.grades', 'reports.logbook', 'reports.obe-pdf',
        'showcase.publish', 'showcase.feature', 'showcase.unfeature', 'showcase.moderation',
        'showcase.comments.approve', 'showcase.comments.reject',
    ];

    foreach ($staffRoutes as $name) {
        expect($middleware[$name])->toContain($staff);
    }

    $adminRoutes = collect(authenticatedRoutes())
        ->filter(fn ($route) => str_starts_with($route->uri(), 'admin/') || $route->uri() === 'audit-log');

    expect($adminRoutes)->not->toBeEmpty();
    $adminRoutes->each(fn ($route) => expect($route->gatherMiddleware())->toContain('role:admin'));
});
