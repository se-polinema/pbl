<?php

namespace App\Services\Git;

use App\Contracts\GitProvider;
use App\Enums\GitHost;
use Illuminate\Support\Facades\Http;

class GitHubProvider implements GitProvider
{
    public function getCommit(string $repoUrl, string $hash, ?string $token = null): ?array
    {
        $repository = RepositoryUrl::parse($repoUrl, GitHost::Github);

        // Nothing unchecked goes into a request that carries the team's token.
        if (! $repository || ! preg_match('/^[0-9a-fA-F]{7,64}$/D', $hash)) {
            return null;
        }

        $headers = ['Accept' => 'application/vnd.github+json'];
        if ($token) {
            $headers['Authorization'] = "Bearer {$token}";
        }

        $response = Http::withHeaders($headers)
            ->connectTimeout(5)
            ->timeout(15)
            ->get("https://api.github.com/repos/{$repository->owner}/{$repository->repository}/commits/{$hash}");

        if (! $response->successful()) {
            return null;
        }

        $data = $response->json();

        return [
            'hash'         => $data['sha'],
            'author_email' => $data['commit']['author']['email'] ?? null,
            'author_name'  => $data['commit']['author']['name'] ?? null,
            'message'      => $data['commit']['message'] ?? null,
            'committed_at' => $data['commit']['author']['date'] ?? null,
        ];
    }
}
