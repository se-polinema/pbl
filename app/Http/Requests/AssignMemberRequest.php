<?php

namespace App\Http\Requests;

use App\Enums\TeamStatus;
use Illuminate\Foundation\Http\FormRequest;

class AssignMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('assignMember', $this->route('team'));
    }

    public function rules(): array
    {
        return [
            'user_id' => ['bail', 'required', 'uuid', 'exists:users,id'],
            // Past forming, staff say why membership changes.
            'reason' => $this->route('team')->status === TeamStatus::Active
                ? ['required', 'string', 'max:500']
                : ['nullable'],
        ];
    }
}
