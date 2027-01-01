<?php

namespace App\Http\Requests;

use App\Enums\TaskPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('task'));
    }

    public function rules(): array
    {
        return [
            'title'          => ['sometimes', 'required', 'string', 'max:255'],
            'description'    => ['nullable', 'string'],
            'due_date'       => ['nullable', 'date'],
            'priority'       => ['nullable', Rule::enum(TaskPriority::class)],
            'assigned_to_id' => ['bail', 'nullable', 'uuid', Rule::exists('team_members', 'user_id')->where('team_id', $this->route('task')->team_id)],
        ];
    }

    public function messages(): array
    {
        return ['assigned_to_id.exists' => 'Pengguna bukan anggota tim ini.'];
    }
}
