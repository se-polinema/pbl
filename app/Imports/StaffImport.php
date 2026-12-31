<?php

namespace App\Imports;

use App\Models\Department;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\StaffProvisioningService;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

/** Columns: name, email, roles (comma separated), study_program and department (codes). */
class StaffImport extends AccountImport
{
    public function __construct(private StaffProvisioningService $staff) {}

    protected function importRow(array $data): ?string
    {
        if (User::withTrashed()->where('email', strtolower($data['email'] ?? ''))->exists()) {
            $this->skipped++;

            return null;
        }

        $program    = $data['study_program'] ?? '';
        $department = $data['department'] ?? '';

        try {
            $this->staff->save([
                'name'  => $data['name'] ?? '',
                'email' => $data['email'] ?? '',
                'roles' => array_values(array_filter(array_map('trim', explode(',', $data['roles'] ?? '')))),
                // An unknown code is kept as an id that cannot exist, so validation names the column.
                'study_program_id' => $program === '' ? null : (StudyProgram::where('code', $program)->value('id') ?? Str::orderedUuid()->toString()),
                'department_id'    => $department === '' ? null : (Department::where('code', $department)->value('id') ?? Str::orderedUuid()->toString()),
            ]);
        } catch (ValidationException $e) {
            return $e->validator->errors()->first();
        }

        $this->imported++;

        return null;
    }
}
