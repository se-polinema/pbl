<?php

namespace Database\Factories;

use App\Models\ClassGroup;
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
            'class_group_id' => function (array $attributes) {
                $block = PblBlock::findOrFail($attributes['pbl_block_id']);

                return ClassGroup::factory()->create([
                    'study_program_id' => $block->study_program_id,
                    'academic_term_id' => $block->academic_term_id,
                ])->id;
            },
            'enrolled_at'  => now(),
        ];
    }
}
