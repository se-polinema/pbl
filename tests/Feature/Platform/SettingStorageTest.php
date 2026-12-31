<?php

use App\Models\Setting;
use Illuminate\Support\Facades\DB;

function queriesDuring(Closure $callback): array
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $callback();
    DB::disableQueryLog();

    return array_column(DB::getQueryLog(), 'query');
}

it('reads settings from the cache and refreshes it on save and delete', function () {
    Setting::set('flag', '1');
    Setting::get('flag');

    expect(queriesDuring(fn () => Setting::get('flag')))->toBe([]);

    Setting::set('flag', '0');
    expect(Setting::get('flag'))->toBe('0');

    Setting::findOrFail('flag')->delete();
    expect(Setting::get('flag', 'none'))->toBe('none');
});

it('does not query settings while booting', function () {
    $queries = queriesDuring(fn () => (new App\Providers\AppServiceProvider(app()))->boot());

    expect($queries)->toBe([]);
});

it('follows the stored SIAKAD switch over the configured default', function () {
    config(['services.siakad.enabled' => false]);
    $this->get(route('login.siakad'))->assertNotFound();

    Setting::set('siakad_login_enabled', '1');
    $this->get(route('login.siakad'))->assertOk();

    Setting::set('siakad_login_enabled', '0');
    config(['services.siakad.enabled' => true]);
    $this->get(route('login.siakad'))->assertNotFound();
});

it('encrypts secret values and keeps them out of serialization', function () {
    Setting::set('provider_key', 'very-secret', secret: true);

    $stored = DB::table('settings')->where('key', 'provider_key')->value('value');
    $model  = Setting::findOrFail('provider_key');

    expect($stored)->not->toContain('very-secret')
        ->and(Setting::get('provider_key'))->toBe('very-secret')
        ->and($model->toArray())->not->toHaveKey('value')
        ->and($model->toJson())->not->toContain('very-secret')->not->toContain($stored);

    // A later write without the flag must not turn the secret into plain text.
    Setting::set('provider_key', 'rotated');
    expect(DB::table('settings')->where('key', 'provider_key')->value('value'))->not->toContain('rotated')
        ->and(Setting::get('provider_key'))->toBe('rotated');
});
