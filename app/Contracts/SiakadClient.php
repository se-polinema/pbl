<?php
namespace App\Contracts;

interface SiakadClient
{
    /**
     * Verify credentials against the SKKM API.
     * $username accepts a NIM (students) or Portal Polinema account (staff).
     * Returns ['nim', 'name', 'study_program'] on success, null on failure.
     * The password is NEVER stored or logged.
     */
    public function verify(string $username, #[\SensitiveParameter] string $password): ?array;
}
