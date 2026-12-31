<?php

namespace App\Http\Requests;

class UpdateRubricRequest extends RubricRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('rubric'));
    }

    public function rules(): array
    {
        return [
            'name'      => ['sometimes', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ] + $this->definitionRules($this->route('rubric')->course_id, 'sometimes');
    }
}
