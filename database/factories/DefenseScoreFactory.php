<?php

namespace Database\Factories;

use App\Models\Defense;
use App\Models\DefenseScore;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DefenseScore>
 */
class DefenseScoreFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'defense_id'  => Defense::factory(),
            'panelist_id' => User::factory(),
            'scores'      => ['presentation' => 3, 'q_and_a' => 3, 'innovation' => 3, 'impact' => 3],
            'total_score' => 75.0,
            'scored_at'   => now(),
        ];
    }
}
