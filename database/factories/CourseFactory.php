<?php

namespace Database\Factories;

use App\Models\StudyProgram;
use Illuminate\Database\Eloquent\Factories\Factory;

class CourseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'study_program_id' => StudyProgram::factory(),
            'code'             => strtoupper($this->faker->unique()->bothify('??###')),
            'name'             => $this->faker->words(3, true),
            'credits'          => 3,
            'semester'         => $this->faker->numberBetween(1, 8),
            'description'      => null,
            'is_pbl'           => false,
        ];
    }
}
