<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** PRD-04, HARD-12 and HARD-13. */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Str::random(40);

        // Vite's own tags take it from here, the inline scripts from the view.
        Vite::useCspNonce($nonce);
        view()->share('cspNonce', $nonce);

        $response = $next($request);

        $response->headers->set('Content-Security-Policy', $this->policy($nonce));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('X-Frame-Options', 'DENY');

        if (app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }

    private function policy(string $nonce): string
    {
        [$dev, $socket] = $this->devServer();

        $directives = [
            'default-src' => ["'self'"],
            'script-src'  => ["'self'", "'nonce-{$nonce}'", ...$dev],
            // Vue style bindings and the progress bar need inline styles.
            'style-src'   => ["'self'", "'unsafe-inline'", ...$dev],
            // Covers and Google avatars live on other hosts.
            'img-src'     => ["'self'", 'data:', 'https:', ...$dev],
            'font-src'    => ["'self'", ...$dev],
            'connect-src' => ["'self'", ...$dev, ...$socket],
            'object-src'  => ["'none'"],
            'base-uri'    => ["'self'"],
            'form-action' => ["'self'"],
            'frame-ancestors' => ["'none'"],
        ];

        return collect($directives)
            ->map(fn (array $sources, string $name) => $name.' '.implode(' ', $sources))
            ->implode('; ');
    }

    /**
     * Origin and websocket of the running Vite dev server, in local development only.
     *
     * @return array{0: list<string>, 1: list<string>}
     */
    private function devServer(): array
    {
        if (! app()->isLocal() || ! Vite::isRunningHot()) {
            return [[], []];
        }

        $url = parse_url(trim((string) file_get_contents(Vite::hotFile())));

        if (! isset($url['scheme'], $url['host'])) {
            return [[], []];
        }

        $host = $url['host'].(isset($url['port']) ? ':'.$url['port'] : '');

        return [
            [$url['scheme'].'://'.$host],
            [($url['scheme'] === 'https' ? 'wss' : 'ws').'://'.$host],
        ];
    }
}
