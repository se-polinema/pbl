<?php
namespace App\Imports;

use App\Models\User;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsErrors;

class StudentsImport implements ToModel, WithHeadingRow, SkipsOnError
{
    use SkipsErrors;

    private int $imported = 0;
    private int $skipped  = 0;

    public function model(array $row): ?User
    {
        $nim  = trim($row['nim']  ?? '');
        $name = trim($row['name'] ?? $row['nama'] ?? '');

        if (empty($nim)) {
            $this->skipped++;
            return null;
        }

        if (User::where('nim', $nim)->exists()) {
            $this->skipped++;
            return null;
        }

        $this->imported++;

        return new User([
            'nim'           => $nim,
            'name'          => $name,
            'email'         => trim($row['email'] ?? ($nim . '@student.polinema.ac.id')),
            'password'      => null,
            'auth_provider' => 'siakad',
        ]);
    }

    public function importedCount(): int { return $this->imported; }
    public function skippedCount(): int  { return $this->skipped; }
}
