<?php

namespace App\Providers;

use App\Contracts\GitProvider;
use App\Contracts\OriginalityProvider;
use App\Services\Git\GitHubProvider;
use App\Services\Originality\FakeOriginalityProvider;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(GitProvider::class, GitHubProvider::class);
        $this->app->bind(OriginalityProvider::class, FakeOriginalityProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);
    }
}
