<?php

namespace App\Http\Requests;

use App\Enums\ProjectStatus;
use App\Enums\TeamJoinMode;
use App\Models\PblBlock;
use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        $block = PblBlock::find($this->integer('block_id'));

        return $block
            ? $this->user()->can('create', [Team::class, $block, TeamJoinMode::tryFrom((string) $this->input('join_mode'))])
            : $this->user()->can('viewAny', Team::class);
    }

    public function rules(): array
    {
        return [
            'block_id'    => ['required', 'integer', 'exists:pbl_blocks,id'],
            'name'        => ['required', 'string', 'max:255'],
            'code'        => ['nullable', 'string', 'max:10'],
            'max_members' => ['nullable', 'integer', 'min:2', 'max:20'],
            'join_mode'   => ['required', Rule::enum(TeamJoinMode::class)],
            'project_id'  => ['nullable', 'integer', Rule::exists('projects', 'id')
                ->where('pbl_block_id', $this->integer('block_id'))
                ->whereIn('status', [ProjectStatus::Approved->value, ProjectStatus::Active->value])],
        ];
    }
}
