<?php

/*
 * The PRD-02 role-by-action matrix, one row per authenticated route. Every
 * actor not named in a row must get 403; every named actor must get through.
 */

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

require_once __DIR__.'/world.php';
require_once __DIR__.'/matrix.php';

beforeEach(function () {
    Notification::fake();
    Http::fake();
    config(['inertia.ssr.enabled' => false]);
});

it('enforces the matrix', function (string $case) {
    $w = authWorld();
    $row = authorizationMatrix()[$case];

    if (isset($row['before'])) {
        $row['before']($w);
    }

    $results = [];
    foreach (ACTORS as $actor) {
        $response = requestAs($this, $w->{$actor}, $row['method'], $row['url']($w), isset($row['data']) ? $row['data']($w) : []);
        $status = $response->getStatusCode();

        expect($status)->toBeLessThan(500, "{$case} as {$actor}: ".($response->baseResponse->exception ?? null)?->getMessage());

        $results[$actor] = match ($status) {
            403 => 'denied',
            200, 302 => 'allowed',
            default => "status {$status}",
        };
    }

    $expected = [];
    foreach (ACTORS as $actor) {
        $expected[$actor] = in_array($actor, $row['allow'], true) ? 'allowed' : 'denied';
    }

    expect($results)->toBe($expected, $case);
})->with(array_keys(authorizationMatrix()));
