<?php

use Illuminate\Support\Facades\Vite;

function directives(string $policy): array
{
    return collect(explode(';', $policy))->mapWithKeys(function (string $part) {
        [$name, $value] = explode(' ', trim($part), 2) + [1 => ''];

        return [$name => $value];
    })->all();
}

it('sends the security headers on HTML pages, including errors', function (string $url, int $status) {
    $response = $this->get($url)->assertStatus($status)
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeaderMissing('Strict-Transport-Security');

    $policy = directives($response->headers->get('Content-Security-Policy'));

    expect($policy['default-src'])->toBe("'self'")
        ->and($policy['script-src'])->toMatch("/^'self' 'nonce-[A-Za-z0-9]{40}'$/")
        ->and($policy['frame-ancestors'])->toBe("'none'")
        ->and($policy['object-src'])->toBe("'none'")
        ->and($policy['base-uri'])->toBe("'self'")
        ->and($policy['font-src'])->toBe("'self'");
})->with([
    'login'     => ['/login', 200],
    'showcase'  => ['/showcase', 200],
    'not found' => ['/nothing-here', 404],
]);

it('puts the nonce of the request on every inline script', function () {
    $nonces = [];

    foreach ([1, 2] as $request) {
        $response = $this->get('/login');
        preg_match("/'nonce-([^']+)'/", $response->headers->get('Content-Security-Policy'), $match);
        preg_match_all('/<script\b[^>]*>/', $response->getContent(), $tags);

        expect($tags[0])->not->toBeEmpty();
        foreach ($tags[0] as $tag) {
            expect($tag)->toContain('nonce="'.$match[1].'"');
        }
        $nonces[] = $match[1];
    }

    expect($nonces[0])->not->toBe($nonces[1]);
});

it('adds strict transport security in production only', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get('/login')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
});

it('allows the Vite dev server and its websocket while it runs in development', function () {
    $hot = tempnam(sys_get_temp_dir(), 'hot');
    file_put_contents($hot, 'http://127.0.0.1:5173');
    app()->detectEnvironment(fn () => 'local');

    try {
        $this->withVite();
        Vite::useHotFile($hot);
        $policy = directives($this->get('/login')->assertOk()->headers->get('Content-Security-Policy'));

        expect($policy['script-src'])->toContain('http://127.0.0.1:5173')->not->toContain('unsafe')
            ->and($policy['connect-src'])->toContain('ws://127.0.0.1:5173')
            ->and($policy['style-src'])->toContain('http://127.0.0.1:5173');
    } finally {
        unlink($hot);
    }
});

it('loads no font or other asset from a third party', function () {
    expect($this->get('/login')->getContent())->not->toContain('fonts.bunny.net')
        ->and(file_get_contents(resource_path('css/app.css')))->toContain('source-sans-3');
});
