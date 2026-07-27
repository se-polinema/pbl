<?php
namespace App\Contracts;

interface SiakadClient
{
    /**
     * Verify student credentials against the SIAKAD API.
     * Returns student data array on success, null on failure.
     * The password is NEVER stored or logged.
     */
    public function verify(string $nim, #[\SensitiveParameter] string $password): ?array;
}
