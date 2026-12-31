<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

class CpmkFactory extends Factory
{
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'code' => 'CPMK-'.$this->faker->unique()->numberBetween(1, 9999),
            'description' => $this->faker->sentence(),
            'sort_order' => 1,
        ];
    }
}
