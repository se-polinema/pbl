<?php

namespace App\Http\Requests;

use App\Enums\StudentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageRoster', $this->route('classGroup'));
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(StudentStatus::class)],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
