<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MoveEnrollmentClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('enroll', $this->route('block'));
    }

    public function rules(): array
    {
        return [
            'class_group_id' => ['bail', 'required', 'uuid', Rule::exists('class_groups', 'id')
                ->where('study_program_id', $this->route('block')->study_program_id)
                ->where('academic_term_id', $this->route('block')->academic_term_id)],
        ];
    }
}
