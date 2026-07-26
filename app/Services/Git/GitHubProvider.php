<?php

namespace App\Services\Git;

use App\Contracts\GitProvider;
use Illuminate\Support\Facades\Http;

class GitHubProvider implements GitProvider
{
    public function getCommit(string $repoUrl, string $hash, ?string $token = null): ?array
    {
        $parts = explode('/', rtrim($repoUrl, '/'));
        $repo  = array_pop($parts);
        $owner = array_pop($parts);

        $headers = ['Accept' => 'application/vnd.github+json'];
        if ($token) {
            $headers['Authorization'] = "Bearer {$token}";
        }

        $response = Http::withHeaders($headers)
            ->get("https://api.github.com/repos/{$owner}/{$repo}/commits/{$hash}");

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
