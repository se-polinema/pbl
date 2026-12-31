<?php

namespace App\Services\Git;

use App\Enums\GitHost;

/**
 * HARD-17: a repository address that is safe to build an API path from. Only
 * `https://<host of the provider>/<owner>/<repository>` is accepted.
 */
final class RepositoryUrl
{
    private const HOSTS = ['github' => 'github.com', 'gitlab' => 'gitlab.com'];

    private const SEGMENT = '/^(?!\.{1,2}$)[A-Za-z0-9_.-]+$/D';

    private function __construct(public readonly string $owner, public readonly string $repository) {}

    public static function parse(string $url, GitHost $host): ?self
    {
        $parts = parse_url($url);

        if ($parts === false
            || array_diff(array_keys($parts), ['scheme', 'host', 'path']) !== []
            || ($parts['scheme'] ?? '') !== 'https'
            || strtolower($parts['host'] ?? '') !== self::HOSTS[$host->value]) {
            return null;
        }

        $segments = explode('/', trim($parts['path'] ?? '', '/'));

        if (count($segments) !== 2) {
            return null;
        }

        [$owner, $repository] = [$segments[0], preg_replace('/\.git$/', '', $segments[1])];

        return preg_match(self::SEGMENT, $owner) && preg_match(self::SEGMENT, $repository)
            ? new self($owner, $repository)
            : null;
    }
}
