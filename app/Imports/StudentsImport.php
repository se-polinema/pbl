<?php

namespace App\Imports;

use App\Enums\AuthProvider;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class StudentsImport extends AccountImport
{
    /** @var array<int, int> */
    private array $studentIds = [];

    private ?string $unusablePassword = null;

    protected function importRow(array $data): ?string
    {
        $nim  = $data['nim'] ?? '';
        $name = ($data['name'] ?? '') !== '' ? $data['name'] : ($data['nama'] ?? '');

        if (! preg_match(config('import.nim_pattern'), $nim)) {
            return 'NIM is missing or not in the expected format.';
        }

        $existing = User::withTrashed()->where('nim', $nim)->first();

        if ($existing) {
            $this->skipped++;

            // A listed student who already has an account still belongs to the imported class.
            if (! $existing->trashed() && $existing->isStudent()) {
                $this->studentIds[] = $existing->id;
            }

            return null;
        }

        $email = Str::lower(($data['email'] ?? '') !== '' ? $data['email'] : $nim.'@student.polinema.ac.id');

        $validator = Validator::make(compact('name', 'email'), [
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        ]);

        if ($validator->fails()) {
            return $validator->errors()->first();
        }

        // SEC-27: random and never shown; students sign in through SIAKAD. One hash
        // serves the whole file, as nobody knows the value behind it.
        $this->unusablePassword ??= Hash::make(Str::random(64));

        $student = User::create([
            'nim'           => $nim,
            'name'          => $name,
            'email'         => $email,
            'password'      => $this->unusablePassword,
            'auth_provider' => AuthProvider::Siakad,
        ]);
        $student->assignRole('student');

        $this->imported++;
        $this->studentIds[] = $student->id;

        return null;
    }

    /** @return array<int, int> Accounts of the students listed in the file. */
    public function studentIds(): array
    {
        return array_values(array_unique($this->studentIds));
    }
}
