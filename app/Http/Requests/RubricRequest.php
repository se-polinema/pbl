<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The shape of rubrics.definition, shared by creating and updating (HARD-20). */
abstract class RubricRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    protected function definitionRules(?string $courseId, string $presence): array
    {
        return [
            'definition'          => [$presence, 'array:criteria'],
            // May be empty while a rubric is being set up; otherwise the weights add up to 100.
            'definition.criteria' => ['present_with:definition', 'array', 'list', 'max:30', function (string $attribute, mixed $value, Closure $fail) {
                $weights = array_column(array_filter((array) $value, 'is_array'), 'weight');

                if ($value !== [] && (int) array_sum(array_filter($weights, 'is_numeric')) !== 100) {
                    $fail('The weights of the criteria must add up to 100.');
                }
            }],
            'definition.criteria.*'         => ['array:id,name,cpmk_id,weight,levels'],
            'definition.criteria.*.id'      => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9_-]+$/', 'distinct'],
            'definition.criteria.*.name'    => ['required', 'string', 'max:255'],
            'definition.criteria.*.weight'  => ['required', 'integer', 'between:0,100'],
            'definition.criteria.*.cpmk_id' => ['bail', 'nullable', 'uuid', Rule::exists('cpmks', 'id')->where('course_id', $courseId)],
            'definition.criteria.*.levels'               => ['nullable', 'array', 'list', 'max:10'],
            'definition.criteria.*.levels.*'             => ['array:score,label,description'],
            'definition.criteria.*.levels.*.score'       => ['required', 'integer', 'between:1,4'],
            'definition.criteria.*.levels.*.label'       => ['required', 'string', 'max:255'],
            'definition.criteria.*.levels.*.description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
