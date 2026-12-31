<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ApproveProposalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('review', $this->route('proposal'));
    }

    public function rules(): array
    {
        return [
            'reviewer_notes' => 'nullable|string',
        ];
    }
}
