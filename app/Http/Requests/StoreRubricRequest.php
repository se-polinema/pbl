<?php

namespace App\Http\Requests;

use App\Models\Rubric;
use Illuminate\Validation\Rule;

class StoreRubricRequest extends RubricRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', [Rubric::class, $this->route('block'), $this->integer('course_id') ?: null]);
    }

    public function rules(): array
    {
        $block = $this->route('block');

        return [
            'course_id' => ['required', 'integer', Rule::exists('block_courses', 'course_id')->where('pbl_block_id', $block->id),
                // One rubric per course and block.
                Rule::unique('rubrics', 'course_id')->where('pbl_block_id', $block->id)],
            'name' => ['required', 'string', 'max:255'],
        ] + $this->definitionRules($this->integer('course_id'), 'required');
    }
}
