<?php

namespace App\Providers;

use App\Contracts\GitProvider;
use App\Contracts\OriginalityProvider;
use App\Contracts\SiakadClient;
use App\Services\Git\GitHubProvider;
use App\Services\Originality\FakeOriginalityProvider;
use App\Services\Siakad\HttpSiakadClient;
use App\Services\TermContext;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(GitProvider::class, GitHubProvider::class);
        $this->app->bind(OriginalityProvider::class, FakeOriginalityProvider::class);
        $this->app->bind(SiakadClient::class, HttpSiakadClient::class);

        // Memoised per-request: resolves & caches the active term once per request.
        $this->app->scoped(TermContext::class, TermContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);
    }
}
