<?php

namespace App\Http\Requests;

use App\Models\ExpoFeedback;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class IndustryFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('industryFeedback', [ExpoFeedback::class, $this->route('team')]);
    }

    public function rules(): array
    {
        return [
            'contact_name' => ['nullable', 'string', 'max:255'],
            'organization' => ['required', 'string', 'max:255'],
            'rating'       => ['required', 'integer', 'between:1,5'],
            'comment'      => ['nullable', 'string', 'max:2000'],
            // Free questions: at most 20 short keys with one plain value each.
            'responses'    => ['nullable', 'array', 'max:20', function (string $attribute, mixed $value, Closure $fail) {
                foreach (is_array($value) ? $value : [] as $key => $answer) {
                    if (! preg_match('/^[a-z0-9_]{1,50}$/D', (string) $key)) {
                        $fail('A response key may only hold lower case letters, digits and underscores.');
                    } elseif ($answer !== null && ! is_scalar($answer)) {
                        $fail("The response \"{$key}\" must be a single value.");
                    } elseif (is_string($answer) && mb_strlen($answer) > 1000) {
                        $fail("The response \"{$key}\" may not be longer than 1000 characters.");
                    }
                }
            }],
        ];
    }
}
