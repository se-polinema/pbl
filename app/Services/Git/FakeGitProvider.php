<?php

namespace App\Services\Git;

use App\Contracts\GitProvider;

class FakeGitProvider implements GitProvider
{
    private array $commits = [];

    public function seed(string $repoUrl, string $hash, array $data): void
    {
        $this->commits["{$repoUrl}::{$hash}"] = $data;
    }

    public function getCommit(string $repoUrl, string $hash, ?string $token = null): ?array
    {
        return $this->commits["{$repoUrl}::{$hash}"] ?? null;
    }
}
