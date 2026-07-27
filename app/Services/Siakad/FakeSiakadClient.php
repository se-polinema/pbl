<?php
namespace App\Services\Siakad;

use App\Contracts\SiakadClient;

class FakeSiakadClient implements SiakadClient
{
    private array $validCredentials = [];

    public function seed(string $nim, string $password, array $data = []): static
    {
        $this->validCredentials[$nim . ':' . $password] = array_merge([
            'nim'   => $nim,
            'name'  => 'Student ' . $nim,
            'email' => $nim . '@student.polinema.ac.id',
            'prodi' => 'Teknik Informatika',
        ], $data);
        return $this;
    }

    public function verify(string $nim, #[\SensitiveParameter] string $password): ?array
    {
        return $this->validCredentials[$nim . ':' . $password] ?? null;
    }
}
