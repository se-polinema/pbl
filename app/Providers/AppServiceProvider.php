<?php

namespace App\Providers;

use App\Contracts\GitProvider;
use App\Contracts\OriginalityProvider;
use App\Contracts\SiakadClient;
use App\Services\Git\GitHubProvider;
use App\Services\Originality\FakeOriginalityProvider;
use App\Services\Siakad\DemoSiakadClient;
use App\Services\Siakad\HttpSiakadClient;
use App\Services\TermContext;
use App\Support\MorphMap;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(GitProvider::class, GitHubProvider::class);
        $this->app->bind(OriginalityProvider::class, FakeOriginalityProvider::class);
        $this->app->bind(SiakadClient::class, fn ($app) => $app->make(
            config('services.siakad.driver') === 'demo' && $app->environment(['local', 'testing'])
                ? DemoSiakadClient::class
                : HttpSiakadClient::class,
        ));

        // Memoised per-request: resolves & caches the active term once per request.
        $this->app->scoped(TermContext::class, TermContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        Relation::enforceMorphMap(MorphMap::ALIASES);

        // Override the siakad.enabled config from the DB settings table when available.
        // Falls back to env/config default when the table doesn't exist yet (first migration
        // run, test environments that don't seed settings).
        try {
            $val = DB::table('settings')->where('key', 'siakad_login_enabled')->value('value');
            if ($val !== null) {
                config(['services.siakad.enabled' => (bool) (int) $val]);
            }
        } catch (\Throwable) {
            // DB not ready — ignore; config default stays in effect.
        }
    }
}
