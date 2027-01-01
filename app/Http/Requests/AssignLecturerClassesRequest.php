<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignLecturerClassesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('assignClasses', $this->route('block'));
    }

    public function rules(): array
    {
        $block = $this->route('block');

        return [
            // Empty means all classes of the block.
            'class_group_ids'   => ['present', 'array'],
            'class_group_ids.*' => ['bail', 'uuid', 'distinct', Rule::exists('class_groups', 'id')
                ->where('study_program_id', $block->study_program_id)
                ->where('academic_term_id', $block->academic_term_id)],
        ];
    }

    public function messages(): array
    {
        return ['class_group_ids.*.exists' => 'Choose classes of this block\'s study program and term.'];
    }
}
