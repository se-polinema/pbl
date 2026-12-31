<?php

use App\Providers\AppServiceProvider;

it('refuses to boot in production with debugging on, without showing details', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['app.debug' => true]);

    expect(fn () => (new AppServiceProvider(app()))->boot())->toThrow(RuntimeException::class, 'APP_DEBUG')
        ->and(config('app.debug'))->toBeFalse();
});

it('boots in production with debugging off', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['app.debug' => false]);

    expect(fn () => (new AppServiceProvider(app()))->boot())->not->toThrow(RuntimeException::class);
});

it('ships a production environment template with safe values', function () {
    $template = file_get_contents(base_path('.env.production.example'));

    foreach ([
        'APP_ENV=production', 'APP_DEBUG=false', 'LOG_LEVEL=warning',
        'SESSION_SECURE_COOKIE=true', 'SESSION_ENCRYPT=true', 'TRUSTED_PROXIES=127.0.0.1,::1',
    ] as $line) {
        expect($template)->toMatch('/^'.preg_quote($line, '/').'$/m');
    }
});

it('marks the session cookie secure in production unless told otherwise', function () {
    $secure = function (string $environment) {
        $previous = $_ENV['APP_ENV'] ?? null;
        $_ENV['APP_ENV'] = $environment;

        try {
            return (require config_path('session.php'))['secure'];
        } finally {
            $_ENV['APP_ENV'] = $previous;
        }
    };

    expect($secure('production'))->toBeTrue()->and($secure('local'))->toBeFalse();
});

it('publishes the database and Adminer on loopback only, without a built-in password', function () {
    $compose = file_get_contents(base_path('docker-compose.yml'));

    expect($compose)->toContain('"127.0.0.1:5432:5432"')->toContain('"127.0.0.1:8080:8080"')
        ->toContain('POSTGRES_PASSWORD: ${DB_PASSWORD:?')->not->toContain('pbl_secret');
});

it('keeps the dev server on loopback with the tunnel as an opt-in', function () {
    $config = file_get_contents(base_path('vite.config.js'));

    expect($config)->toContain("host: '127.0.0.1'")->toContain('VITE_TUNNEL_HOST')
        ->not->toContain('0.0.0.0')->not->toContain('cors: true')->not->toContain('dhanifudin');
});

it('keeps raw HTML and unvalidated input out of the code', function () {
    $sources = fn (string $path) => collect(Illuminate\Support\Facades\File::allFiles($path))
        ->filter(fn ($file) => str_contains($file->getContents(), str_contains($path, 'js') ? 'v-html' : 'request->all()'))
        ->map->getRelativePathname()->values()->all();

    expect($sources(resource_path('js')))->toBe([])
        ->and($sources(app_path('Http')))->toBe([]);
});

it('audits both dependency trees from one composer script', function () {
    $scripts = json_decode(file_get_contents(base_path('composer.json')), true)['scripts'];

    expect($scripts['audit:deps'])->toBe(['@composer audit --locked --ignore-severity=low', 'npm audit --audit-level=high']);
});
