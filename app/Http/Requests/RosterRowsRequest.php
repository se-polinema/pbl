<?php

namespace App\Http\Requests;

use App\Enums\StudentStatus;
use App\Models\AcademicTerm;
use App\Models\ClassGroup;
use App\Support\Uuid;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The rows of a previewed class list, sent back to be applied; checked again. */
class RosterRowsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('fillTerm', [ClassGroup::class, AcademicTerm::find(Uuid::orNull($this->input('academic_term_id')))]);
    }

    public function rules(): array
    {
        return [
            'academic_term_id' => ['bail', 'required', 'uuid', 'exists:academic_terms,id'],
            'rows' => ['required', 'array', 'min:1', 'max:'.config('import.max_rows')],
            'rows.*.nim' => ['bail', 'required', 'string', 'distinct', 'regex:'.config('import.nim_pattern')],
            'rows.*.name' => ['nullable', 'string', 'max:255'],
            'rows.*.class' => ['nullable', 'string', 'max:'.ClassGroup::NAME_LENGTH],
            'rows.*.status' => ['nullable', Rule::enum(StudentStatus::class)],
        ];
    }

    public function term(): AcademicTerm
    {
        return AcademicTerm::findOrFail($this->validated('academic_term_id'));
    }
}
