<?php

namespace Database\Factories;

use App\Models\AcademicTerm;
use App\Models\ScheduleTemplate;
use App\Models\StudyProgram;
use Illuminate\Database\Eloquent\Factories\Factory;

class PblBlockFactory extends Factory
{
    public function definition(): array
    {
        return [
            'study_program_id'     => StudyProgram::factory(),
            'academic_term_id'     => AcademicTerm::factory(),
            'schedule_template_id' => ScheduleTemplate::factory(),
            'coordinator_id'       => null,
            'name'                 => 'PBL ' . $this->faker->words(2, true),
            'description'          => null,
            'status'               => 'active',
            'max_teams_per_project' => 1,
        ];
    }
}
