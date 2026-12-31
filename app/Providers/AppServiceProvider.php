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
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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

        $this->registerRateLimiters();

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

    /**
     * Named limiters of the unauthenticated entry points (SEC-21, SEC-22). Those
     * keyed by address rely on the trusted-proxy setup of the deployment.
     */
    private function registerRateLimiters(): void
    {
        RateLimiter::for('siakad-login', function (Request $request) {
            $nim = Str::lower(trim((string) (is_string($request->input('nim')) ? $request->input('nim') : '')));
            $tooMany = fn (Request $request, array $headers) => back()->withErrors([
                'nim' => 'Too many attempts. Try again in '.($headers['Retry-After'] ?? 60).' seconds.',
            ])->onlyInput('nim');

            // Never by NIM alone: that would let anyone lock a student out.
            return [
                Limit::perMinute(5)->by('nim:'.$nim.'|'.$request->ip())->response($tooMany),
                Limit::perMinute((int) config('rate_limits.siakad_per_ip'))->by('ip:'.$request->ip())->response($tooMany),
            ];
        });

        RateLimiter::for('oauth', fn (Request $request) => Limit::perMinute((int) config('rate_limits.oauth'))->by($request->ip()));
        RateLimiter::for('showcase-clap', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
        RateLimiter::for('showcase-comment', fn (Request $request) => Limit::perMinute(5)->by($request->user()?->id ?? $request->ip()));
    }
}
