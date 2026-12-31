<?php

namespace App\Http\Requests;

use App\Enums\ProjectStatus;
use App\Enums\TeamJoinMode;
use App\Models\PblBlock;
use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Support\Uuid;

class StoreTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        $block = PblBlock::find(Uuid::orNull($this->input('block_id')));

        return $block
            ? $this->user()->can('create', [Team::class, $block, TeamJoinMode::tryFrom((string) $this->input('join_mode'))])
            : $this->user()->can('viewAny', Team::class);
    }

    public function rules(): array
    {
        return [
            'block_id'    => ['bail', 'required', 'uuid', 'exists:pbl_blocks,id'],
            'name'        => ['required', 'string', 'max:255'],
            'code'        => ['nullable', 'string', 'max:10'],
            'max_members' => ['nullable', 'integer', 'min:2', 'max:20'],
            'join_mode'   => ['required', Rule::enum(TeamJoinMode::class)],
            'project_id'  => ['bail', 'nullable', 'uuid', Rule::exists('projects', 'id')
                ->where('pbl_block_id', Uuid::orNull($this->input('block_id')))
                ->whereIn('status', [ProjectStatus::Approved->value, ProjectStatus::Active->value])],
        ];
    }
}
