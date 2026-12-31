<?php

namespace App\Services\Siakad;

use App\Contracts\SiakadClient;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Stands in for SKKM on a developer machine: accepts seeded demo students
 * (NIM in the reserved range) with the password stored for them.
 */
class DemoSiakadClient implements SiakadClient
{
    /** No real NIM starts with this. */
    public const NIM_PREFIX = '99';

    public function verify(string $username, #[\SensitiveParameter] string $password): ?array
    {
        // The container binds this class in local and testing only; this holds if that changes.
        if (! app()->environment(['local', 'testing']) || ! str_starts_with($username, self::NIM_PREFIX)) {
            return null;
        }

        $user = User::where('nim', $username)->first();

        if (! $user || ! $user->password || ! Hash::check($password, $user->password)) {
            return null;
        }

        return ['nim' => $user->nim, 'name' => $user->name];
    }
}
