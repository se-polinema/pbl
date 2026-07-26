<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:255'],
            'code'        => ['nullable', 'string', 'max:10'],
            'max_members' => ['nullable', 'integer', 'min:2', 'max:20'],
            'join_mode'   => ['required', 'in:open,lecturer_assign'],
            'project_id'  => ['nullable', 'integer', 'exists:projects,id'],
        ];
    }
}
