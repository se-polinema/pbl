<?php

namespace App\Http\Requests;

use App\Enums\TeamJoinMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'join_mode'   => ['required', Rule::enum(TeamJoinMode::class)],
            'project_id'  => ['nullable', 'integer', 'exists:projects,id'],
        ];
    }
}
