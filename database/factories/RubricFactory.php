<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\PblBlock;
use Illuminate\Database\Eloquent\Factories\Factory;

class RubricFactory extends Factory
{
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'pbl_block_id' => PblBlock::factory(),
            'name' => $this->faker->sentence(3),
            'definition' => ['criteria' => [['id' => 'c1', 'name' => 'Kualitas', 'weight' => 100]]],
            'is_active' => true,
        ];
    }
}
