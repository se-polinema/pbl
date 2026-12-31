<?php

namespace App\Http\Requests;

use App\Models\Rubric;
use Illuminate\Validation\Rule;
use App\Support\Uuid;

class StoreRubricRequest extends RubricRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', [Rubric::class, $this->route('block'), Uuid::orNull($this->input('course_id'))]);
    }

    public function rules(): array
    {
        $block = $this->route('block');

        return [
            'course_id' => ['bail', 'required', 'uuid', Rule::exists('block_courses', 'course_id')->where('pbl_block_id', $block->id),
                // One rubric per course and block.
                Rule::unique('rubrics', 'course_id')->where('pbl_block_id', $block->id)],
            'name' => ['required', 'string', 'max:255'],
        ] + $this->definitionRules(Uuid::orNull($this->input('course_id')), 'required');
    }
}
