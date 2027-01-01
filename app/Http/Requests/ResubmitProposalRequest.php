<?php

namespace App\Http\Requests;

use Illuminate\Support\Arr;

/** The rules of a new proposal, without the block: a resubmission stays in its block. */
class ResubmitProposalRequest extends StoreProjectRequest
{
    public function authorize(): bool
    {
        $proposal = $this->route('project')->latestProposal;

        return $proposal !== null && $this->user()->can('revise', $proposal);
    }

    public function rules(): array
    {
        return Arr::except(parent::rules(), 'pbl_block_id');
    }
}
