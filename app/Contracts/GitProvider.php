<?php

namespace App\Contracts;

interface GitProvider
{
    public function getCommit(string $repoUrl, string $hash, ?string $token = null): ?array;
}
