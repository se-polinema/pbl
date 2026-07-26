<?php

namespace Database\Factories;

use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

class StudyProgramFactory extends Factory
{
    public function definition(): array
    {
        return [
            'department_id' => Department::factory(),
            'code'          => strtoupper($this->faker->unique()->lexify('???')),
            'name'          => $this->faker->words(3, true),
            'short_name'    => strtoupper($this->faker->unique()->lexify('??')),
            'level'         => 'D4',
            'vision'        => null,
            'mission'       => null,
        ];
    }
}
