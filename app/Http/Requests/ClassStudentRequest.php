<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Services\ClassRosterService;
use Illuminate\Foundation\Http\FormRequest;

class ClassStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageRoster', $this->route('classGroup'));
    }

    public function rules(): array
    {
        return [
            'user_id' => ['bail', 'required', 'uuid', function (string $attribute, mixed $value, \Closure $fail) {
                $student = User::role('student')->find($value);

                if ($student === null || ! app(ClassRosterService::class)->accepts($this->route('classGroup'), $student)) {
                    $fail('Only a student of this study program can be added.');
                }
            }],
        ];
    }
}
