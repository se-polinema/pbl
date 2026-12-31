<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\PblBlock;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class BlockLecturerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'pbl_block_id' => PblBlock::factory(),
            'user_id' => User::factory(),
            'course_id' => Course::factory(),
            'is_coordinator' => false,
        ];
    }
}
