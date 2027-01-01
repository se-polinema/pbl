<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnrollStudentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('enroll', $this->route('block'));
    }

    public function rules(): array
    {
        return [
            'student_ids'   => 'required|array|min:1',
            'student_ids.*' => ['bail', 'uuid', 'exists:users,id', function (string $attribute, mixed $value, \Closure $fail) {
                if (! User::role('student')->whereKey($value)->exists()) {
                    $fail('Hanya mahasiswa yang dapat didaftarkan.');
                }
            }],
            'class_group_id' => ['bail', 'required', 'uuid', Rule::exists('class_groups', 'id')
                ->where('study_program_id', $this->route('block')->study_program_id)
                ->where('academic_term_id', $this->route('block')->academic_term_id)],
        ];
    }
}
