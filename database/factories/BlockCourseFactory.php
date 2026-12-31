<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\PblBlock;
use Illuminate\Database\Eloquent\Factories\Factory;

class BlockCourseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'pbl_block_id' => PblBlock::factory(),
            'course_id' => Course::factory(),
            'grade_weight' => 100,
        ];
    }
}
