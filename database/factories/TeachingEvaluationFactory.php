<?php

namespace Database\Factories;

use App\Models\TeachingEvaluation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeachingEvaluation>
 */
class TeachingEvaluationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pbl_block_id' => \App\Models\PblBlock::factory(),
            'user_id'      => \App\Models\User::factory(),
            'lecturer_id'  => null,
            'responses'    => ['overall' => 4, 'relevance' => 4, 'methodology' => 4, 'support' => 4],
            'score'        => 4.0,
            'submitted_at' => now(),
        ];
    }
}
