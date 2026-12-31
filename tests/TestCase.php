<?php

namespace Tests;

use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Event;

abstract class TestCase extends BaseTestCase
{
    /** @var list<string> */
    private array $leaks = [];

    protected function setUp(): void
    {
        parent::setUp();

        // A fresh clone has no built front-end assets; tests must not depend on them.
        $this->withoutVite();

        // PRD-03: every Inertia page any test renders is checked for leaked credentials.
        Event::listen(RequestHandled::class, function (RequestHandled $handled) {
            $response = $handled->response;
            $original = $response->original ?? null;
            $page = $handled->request->header('X-Inertia')
                ? json_decode((string) $response->getContent(), true)
                : ($original instanceof \Illuminate\View\View ? ($original->getData()['page'] ?? null) : null);

            if (isset($page['props'])) {
                $this->inspectProps(json_decode(json_encode($page['props']), true), $page['component'], 'props');
            }
        });
    }

    protected function assertPostConditions(): void
    {
        $this->assertSame([], array_values(array_unique($this->leaks)), 'Inertia props leak user data.');
        parent::assertPostConditions();
    }

    private function inspectProps(mixed $value, string $component, string $path): void
    {
        if (! is_array($value)) {
            return;
        }

        foreach (['google_id', 'remember_token'] as $key) {
            if (array_key_exists($key, $value)) {
                $this->leaks[] = "{$component}: {$path}.{$key}";
            }
        }

        // Only a user model that skipped the resources has both.
        if (array_key_exists('avatar', $value) && array_key_exists('created_at', $value)) {
            $this->leaks[] = "{$component}: {$path} is a raw user model";
        }

        foreach ($value as $key => $child) {
            $this->inspectProps($child, $component, is_int($key) ? $path : "{$path}.{$key}");
        }
    }
}
