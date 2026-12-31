<?php

namespace App\Http\Requests;

use App\Enums\ProjectSharingMode;
use App\Enums\ProjectType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->hasAnyRole(['student', 'lecturer', 'program_coordinator', 'kaprodi', 'kajur']);
    }

    public function rules(): array
    {
        return [
            'pbl_block_id'       => 'required|exists:pbl_blocks,id',
            'title'              => 'required|string|max:255',
            'description'        => 'nullable|string',
            'type'               => ['required', Rule::enum(ProjectType::class)],
            'sharing_mode'       => ['required', Rule::enum(ProjectSharingMode::class)],
            'max_team_size'      => 'required|integer|min:1|max:20',
            'max_teams'          => 'nullable|integer|min:1|max:10',
            'problem_statement'  => 'nullable|string',
            'expected_outcome'   => 'nullable|string',
            'industry_partner'   => 'nullable|string|max:255',
            'mentor_name'        => 'nullable|string|max:255',
            'mentor_contact'     => 'nullable|string|max:255',
        ];
    }
}
