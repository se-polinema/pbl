<?php

namespace App\Imports;

use App\Enums\StudentStatus;
use App\Models\ClassGroup;

/**
 * Reads a class list: columns nim, name, class and status. It writes nothing;
 * RosterPlanService works out what the rows would change.
 */
class RosterImport extends AccountImport
{
    /** @var array<string, array{nim: string, name: string, class: string, status: string}> by NIM */
    private array $rows = [];

    protected function importRow(array $data): ?string
    {
        $nim = $data['nim'] ?? '';
        $name = ($data['name'] ?? '') !== '' ? $data['name'] : ($data['nama'] ?? '');
        $class = ($data['class'] ?? '') !== '' ? $data['class'] : ($data['kelas'] ?? '');
        $class = ClassGroup::normalizeName($class);
        $status = str_replace(' ', '_', strtolower($data['status'] ?? ''));

        if (! preg_match(config('import.nim_pattern'), $nim)) {
            return 'NIM is missing or not in the expected format.';
        }
        if (isset($this->rows[$nim])) {
            return 'This NIM is listed twice.';
        }
        if ($status !== '' && StudentStatus::tryFrom($status) === null) {
            return 'Status must be one of: '.implode(', ', array_column(StudentStatus::cases(), 'value')).'.';
        }
        if (mb_strlen($class) > ClassGroup::NAME_LENGTH) {
            return 'The class name is too long.';
        }
        if ($class === '' && ($status === '' || $status === StudentStatus::Active->value)) {
            return 'Class is missing.';
        }

        $this->rows[$nim] = compact('nim', 'name', 'class', 'status');

        return null;
    }

    /** @return list<array{nim: string, name: string, class: string, status: string}> */
    public function rows(): array
    {
        return array_values($this->rows);
    }
}
