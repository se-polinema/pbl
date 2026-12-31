<?php

namespace App\Http\Requests;

use App\Models\ExpoFeedback;
use Illuminate\Foundation\Http\FormRequest;

class VisitorFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('feedback', [ExpoFeedback::class, $this->route('team')]);
    }

    public function rules(): array
    {
        return [
            'visitor_name' => ['nullable', 'string', 'max:255'],
            'organization' => ['nullable', 'string', 'max:255'],
            'rating'       => ['required', 'integer', 'between:1,5'],
            'comment'      => ['nullable', 'string', 'max:1000'],
        ];
    }
}
