<?php

namespace App\Http\Requests;

use App\Enums\ProjectSharingMode;
use App\Enums\ProjectType;
use App\Models\PblBlock;
use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Support\Uuid;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $block = PblBlock::find(Uuid::orNull($this->input('pbl_block_id')));

        // Without a block, validation reports it to anyone who may propose at all.
        return $block
            ? $this->user()->can('propose', [Project::class, $block])
            : $this->user()->can('create', Project::class);
    }

    public function rules(): array
    {
        return [
            'pbl_block_id'       => 'bail|required|uuid|exists:pbl_blocks,id',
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
