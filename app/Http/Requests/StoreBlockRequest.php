<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreBlockRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->hasAnyRole(['kaprodi', 'kajur', 'program_coordinator']);
    }

    public function rules(): array
    {
        return [
            'study_program_id'     => 'required|exists:study_programs,id',
            'academic_term_id'     => 'required|exists:academic_terms,id',
            'schedule_template_id' => 'required|exists:schedule_templates,id',
            'name'                 => 'required|string|max:255',
            'description'          => 'nullable|string',
            'coordinator_id'       => 'nullable|exists:users,id',
            'max_teams_per_project' => 'nullable|integer|min:1|max:10',
            'course_ids'           => 'required|array|min:1',
            'course_ids.*'         => 'exists:courses,id',
            'lecturer_assignments' => 'nullable|array',
            'lecturer_assignments.*.user_id'   => 'required|exists:users,id',
            'lecturer_assignments.*.course_id' => 'required|exists:courses,id',
        ];
    }
}
