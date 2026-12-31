<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
            'student_ids.*' => 'bail|uuid|exists:users,id',
            'class_name'    => 'nullable|string|max:20',
        ];
    }
}
