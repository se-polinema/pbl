<?php

namespace App\Http\Requests;

use App\Models\AcademicTerm;
use App\Models\ClassGroup;
use App\Support\Uuid;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Creating a class takes its program, term and name; changing it takes the name and level only. */
class ClassGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classGroup = $this->route('classGroup');

        if ($classGroup) {
            return $this->user()->can('update', $classGroup);
        }

        $programId = $this->input('study_program_id');

        return $this->user()->can('create', [
            ClassGroup::class, is_string($programId) ? $programId : null, AcademicTerm::find(Uuid::orNull($this->input('academic_term_id'))),
        ]);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => ClassGroup::normalizeName($this->input('name'))]);
        }
    }

    public function rules(): array
    {
        $classGroup = $this->route('classGroup');

        $owner = $classGroup ? [] : [
            'study_program_id' => ['bail', 'required', 'uuid', Rule::exists('study_programs', 'id')->whereNull('deleted_at')],
            'academic_term_id' => ['bail', 'required', 'uuid', 'exists:academic_terms,id'],
        ];

        $unique = Rule::unique('class_groups', 'name')
            ->where('study_program_id', $classGroup?->study_program_id ?? $this->uuidInput('study_program_id'))
            ->where('academic_term_id', $classGroup?->academic_term_id ?? $this->uuidInput('academic_term_id'))
            ->ignore($classGroup?->id);

        return $owner + [
            'name'  => ['bail', 'required', 'string', 'max:'.ClassGroup::NAME_LENGTH, $unique],
            // Left out, a new class takes it from its name and a renamed one keeps it.
            'level' => ['sometimes', 'nullable', 'integer', Rule::in(ClassGroup::LEVELS)],
        ];
    }

    /** A value that is no UUID must not reach the query; its own rule reports it. */
    private function uuidInput(string $key): ?string
    {
        $value = $this->input($key);

        return is_string($value) && \Illuminate\Support\Str::isUuid($value) ? $value : null;
    }
}
