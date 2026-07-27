<?php

namespace Database\Factories;

use App\Models\PblBlock;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class EnrollmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'pbl_block_id' => PblBlock::factory(),
            'user_id'      => User::factory(),
            'class_name'   => '3A',
            'enrolled_at'  => now(),
        ];
    }
}
