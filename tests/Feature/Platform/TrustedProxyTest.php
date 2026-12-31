<?php

use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware('web')->get('/proxy-probe', fn () => [
        'ip'     => request()->ip(),
        'secure' => request()->isSecure(),
        'host'   => request()->getHost(),
    ]);
});

$forwarded = [
    'X-Forwarded-For'   => '198.51.100.7',
    'X-Forwarded-Proto' => 'https',
    'X-Forwarded-Host'  => 'forged.example',
];

it('trusts no proxy by default', function () use ($forwarded) {
    expect(config('trustedproxy.proxies'))->toBe([]);

    $this->get('/proxy-probe', $forwarded)
        ->assertExactJson(['ip' => '127.0.0.1', 'secure' => false, 'host' => 'localhost']);
});

it('honours forwarded headers from a configured proxy', function () use ($forwarded) {
    config(['trustedproxy.proxies' => ['127.0.0.1', '::1']]);

    $this->get('/proxy-probe', $forwarded)
        ->assertExactJson(['ip' => '198.51.100.7', 'secure' => true, 'host' => 'forged.example']);
});

it('ignores forwarded headers from an address that is not a configured proxy', function () use ($forwarded) {
    config(['trustedproxy.proxies' => ['10.0.0.1']]);

    $this->get('/proxy-probe', $forwarded)->assertJson(['ip' => '127.0.0.1', 'secure' => false]);
});

it('reads the proxy list from TRUSTED_PROXIES', function () {
    $_ENV['TRUSTED_PROXIES'] = '127.0.0.1, ::1';

    try {
        expect((require config_path('trustedproxy.php'))['proxies'])->toBe(['127.0.0.1', '::1']);
    } finally {
        unset($_ENV['TRUSTED_PROXIES']);
    }
});
