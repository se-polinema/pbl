<?php

namespace App\Http\Requests;

use App\Enums\SemesterType;
use App\Models\AcademicTerm;
use App\Services\AcademicTermService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AcademicTermRequest extends FormRequest
{
    public function authorize(): bool
    {
        $term = $this->route('academicTerm');

        return $term ? $this->user()->can('update', $term) : $this->user()->can('create', AcademicTerm::class);
    }

    public function rules(): array
    {
        return [
            'semester_type' => ['bail', 'required', Rule::enum(SemesterType::class)],
            'academic_year' => ['bail', 'required', 'integer', 'between:2000,2100'],
            'start_date' => ['bail', 'required', 'date_format:Y-m-d'],
            'end_date' => ['bail', 'required', 'date_format:Y-m-d', 'after:start_date'],
        ];
    }

    /** @return list<\Closure> */
    public function after(AcademicTermService $terms): array
    {
        return [function (Validator $validator) use ($terms) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $term = $this->route('academicTerm');
            $others = AcademicTerm::when($term, fn ($q) => $q->whereKeyNot($term->id));

            if ((clone $others)->where('semester_type', $this->input('semester_type'))->where('academic_year', $this->integer('academic_year'))->exists()) {
                $validator->errors()->add('academic_year', 'This semester of this academic year already exists.');
            }

            $overlapping = (clone $others)->whereDate('start_date', '<=', $this->input('end_date'))
                ->whereDate('end_date', '>=', $this->input('start_date'))
                ->first();

            if ($overlapping !== null) {
                $validator->errors()->add('start_date', "The dates overlap {$overlapping->label}.");
            }

            if ($term && $this->input('start_date') !== $term->start_date->toDateString() && $terms->startIsFixed($term)) {
                $validator->errors()->add('start_date', 'Logbooks are counted in weeks from this date, so it cannot change.');
            }
        }];
    }
}
