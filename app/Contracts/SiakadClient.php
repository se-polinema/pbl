<?php
namespace App\Contracts;

interface SiakadClient
{
    /**
     * Verify credentials against the library member API.
     * $username accepts a NIM (students) or Portal Polinema account (staff).
     * Returns ['nim', 'name'] on success, null on failure.
     * The password is NEVER stored or logged.
     */
    public function verify(string $username, #[\SensitiveParameter] string $password): ?array;
}
