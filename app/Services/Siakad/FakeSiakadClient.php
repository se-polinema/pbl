<?php
namespace App\Services\Siakad;

use App\Contracts\SiakadClient;

class FakeSiakadClient implements SiakadClient
{
    private array $validCredentials = [];

    public function seed(string $username, string $password, array $data = []): static
    {
        $this->validCredentials[$username . ':' . $password] = array_merge([
            'nim'  => $username,
            'name' => 'Student ' . $username,
        ], $data);
        return $this;
    }

    public function verify(string $username, #[\SensitiveParameter] string $password): ?array
    {
        return $this->validCredentials[$username . ':' . $password] ?? null;
    }
}
