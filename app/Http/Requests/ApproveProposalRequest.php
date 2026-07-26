<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ApproveProposalRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->hasAnyRole(['lecturer', 'program_coordinator', 'kaprodi', 'kajur']);
    }

    public function rules(): array
    {
        return [
            'reviewer_notes' => 'nullable|string',
        ];
    }
}
