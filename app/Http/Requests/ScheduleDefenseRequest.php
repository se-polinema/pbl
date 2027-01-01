<?php

namespace App\Http\Requests;

use App\Models\Defense;
use Illuminate\Foundation\Http\FormRequest;

class ScheduleDefenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('schedule', [Defense::class, $this->route('team')]);
    }

    public function rules(): array
    {
        return [
            'scheduled_at'     => ['required', 'date'],
            'location'         => ['nullable', 'string', 'max:255'],
            'duration_minutes' => ['nullable', 'integer', 'min:15', 'max:300'],
            'panel_user_ids'   => ['nullable', 'array', 'max:20'],
            'panel_user_ids.*' => ['bail', 'uuid', 'exists:users,id'],
        ];
    }
}
