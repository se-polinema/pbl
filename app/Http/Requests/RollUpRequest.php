<?php

namespace App\Http\Requests;

use App\Models\AcademicTerm;
use App\Models\ClassGroup;
use App\Support\Uuid;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RollUpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('fillTerm', [ClassGroup::class, AcademicTerm::find(Uuid::orNull($this->input('academic_term_id')))]);
    }

    public function rules(): array
    {
        return [
            'academic_term_id' => ['bail', 'required', 'uuid', 'exists:academic_terms,id'],
            'from' => ['bail', 'required', 'uuid', 'exists:academic_terms,id', function (string $attribute, mixed $value, \Closure $fail) {
                $target = $this->input('academic_term_id');
                $to = is_string($target) && \Illuminate\Support\Str::isUuid($target) ? AcademicTerm::find($target) : null;

                if ($to !== null && AcademicTerm::find($value)->start_date >= $to->start_date) {
                    $fail('Choose classes of an earlier term.');
                }
            }],
            'classes' => ['required', 'array', 'min:1'],
            'classes.*.id' => ['bail', 'required', 'uuid', 'distinct', Rule::exists('class_groups', 'id')
                ->where('study_program_id', $this->user()->study_program_id)
                ->where('academic_term_id', Uuid::orNull($this->input('from')))],
            'classes.*.name' => ['nullable', 'string', 'max:'.ClassGroup::NAME_LENGTH],
        ];
    }

    public function term(): AcademicTerm
    {
        return AcademicTerm::findOrFail($this->validated('academic_term_id'));
    }
}
