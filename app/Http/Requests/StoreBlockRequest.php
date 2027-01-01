<?php

namespace App\Http\Requests;

use App\Models\AcademicTerm;
use App\Models\PblBlock;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use App\Support\Uuid;

class StoreBlockRequest extends FormRequest
{
    public function authorize(): bool
    {
        $programId = $this->input('study_program_id');

        return $this->user()->can('create', [
            PblBlock::class, Uuid::orNull($programId), AcademicTerm::find(Uuid::orNull($this->input('academic_term_id'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'study_program_id'     => 'bail|required|uuid|exists:study_programs,id',
            'academic_term_id'     => 'bail|required|uuid|exists:academic_terms,id',
            'schedule_template_id' => 'bail|required|uuid|exists:schedule_templates,id',
            'name'                 => 'required|string|max:255',
            'description'          => 'nullable|string',
            'coordinator_id'       => 'bail|nullable|uuid|exists:users,id',
            'max_teams_per_project' => 'nullable|integer|min:1|max:10',
            'course_ids'           => 'required|array|min:1',
            'course_ids.*'         => 'bail|uuid|exists:courses,id',
            'lecturer_assignments' => 'nullable|array',
            'lecturer_assignments.*.user_id'   => 'bail|required|uuid|exists:users,id',
            'lecturer_assignments.*.course_id' => 'bail|required|uuid|exists:courses,id',
        ];
    }
}
