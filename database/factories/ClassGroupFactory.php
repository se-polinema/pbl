<?php

namespace Database\Factories;

use App\Models\AcademicTerm;
use App\Models\StudyProgram;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClassGroupFactory extends Factory
{
    public function definition(): array
    {
        return [
            'study_program_id' => StudyProgram::factory(),
            'academic_term_id' => AcademicTerm::factory(),
            'name'             => $this->faker->unique()->bothify('#?-??'),
        ];
    }
}
