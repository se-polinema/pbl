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
            // The new leader of a team the student leads; left out, the earliest member.
            'leaders' => ['sometimes', 'array'],
            'leaders.*' => ['bail', 'nullable', 'uuid', 'exists:users,id'],
        ];
    }
}
