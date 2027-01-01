<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AssignProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('assignProject', $this->route('team'));
    }

    public function rules(): array
    {
        return [
            'project_id' => ['bail', 'required', 'uuid', 'exists:projects,id'],
        ];
    }
}
