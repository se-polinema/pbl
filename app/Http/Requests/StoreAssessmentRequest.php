<?php

namespace App\Http\Requests;

use App\Models\Assessment;
use App\Models\Rubric;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Support\Uuid;

class StoreAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', [Assessment::class, $this->route('team')]);
    }

    public function rules(): array
    {
        $criteria = collect(Rubric::find(Uuid::orNull($this->input('rubric_id')))?->definition['criteria'] ?? [])->pluck('id')->all();

        return [
            'rubric_id' => ['bail', 'required', 'uuid', 'exists:rubrics,id'],
            // Keys are the criteria of the rubric, values its four levels.
            'scores'         => ['required', $criteria === [] ? 'array' : 'array:'.implode(',', $criteria)],
            'scores.*'       => ['integer', 'between:1,4'],
            'feedback'       => ['nullable', 'string', 'max:5000'],
            'deliverable_id' => ['bail', 'required', 'uuid', Rule::exists('deliverables', 'id')->where('team_id', $this->route('team')->id)->withoutTrashed()],
        ];
    }
}
