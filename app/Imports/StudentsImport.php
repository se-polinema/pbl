<?php

namespace App\Imports;

use App\Enums\AuthProvider;
use App\Models\User;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Row;

class StudentsImport implements OnEachRow, WithHeadingRow
{
    private int $imported = 0;
    private int $skipped  = 0;

    /** @var array<int, int> */
    private array $studentIds = [];

    public function onRow(Row $row): void
    {
        $data  = $row->toArray();
        $nim   = trim($data['nim']  ?? '');
        $name  = trim($data['name'] ?? $data['nama'] ?? '');

        if ($nim === '') {
            $this->skipped++;
            return;
        }

        $existing = User::withTrashed()->where('nim', $nim)->first();

        if ($existing) {
            $this->skipped++;

            // A listed student who already has an account still belongs to the imported class.
            if (! $existing->trashed() && $existing->isStudent()) {
                $this->studentIds[] = $existing->id;
            }

            return;
        }

        $email = trim($data['email'] ?? ($nim . '@student.polinema.ac.id'));

        if (User::withTrashed()->where('email', $email)->exists()) {
            $this->skipped++;
            return;
        }

        $student = User::create([
            'nim'           => $nim,
            'name'          => $name,
            'email'         => $email,
            'password'      => null,
            'auth_provider' => AuthProvider::Siakad,
        ]);
        $student->assignRole('student');

        $this->imported++;
        $this->studentIds[] = $student->id;
    }

    /** @return array<int, int> Accounts of the students listed in the file. */
    public function studentIds(): array
    {
        return array_values(array_unique($this->studentIds));
    }

    public function importedCount(): int { return $this->imported; }
    public function skippedCount(): int  { return $this->skipped; }
}
