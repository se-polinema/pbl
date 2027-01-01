<?php

namespace App\Http\Requests;

use App\Enums\TaskColumn;
use App\Enums\TaskPriority;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', [Task::class, $this->route('team')]);
    }

    public function rules(): array
    {
        return [
            'milestone_id'   => ['bail', 'required', 'uuid', 'exists:milestones,id'],
            'title'          => ['required', 'string', 'max:255'],
            'description'    => ['nullable', 'string'],
            'column'         => ['nullable', Rule::enum(TaskColumn::class)],
            'priority'       => ['nullable', Rule::enum(TaskPriority::class)],
            'due_date'       => ['nullable', 'date'],
            'assigned_to_id' => ['bail', 'nullable', 'uuid', Rule::exists('team_members', 'user_id')->where('team_id', $this->route('team')->id)],
        ];
    }

    public function messages(): array
    {
        return ['assigned_to_id.exists' => 'Pengguna bukan anggota tim ini.'];
    }
}
