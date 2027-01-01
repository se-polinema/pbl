<?php

namespace Database\Factories;

use App\Models\Deliverable;
use App\Models\Rubric;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AssessmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'rubric_id' => Rubric::factory(),
            'team_id' => Team::factory(),
            'deliverable_id' => fn (array $attributes) => Deliverable::factory()->create(['team_id' => $attributes['team_id']])->id,
            'evaluator_id' => User::factory(),
            'scores' => ['c1' => 3, 'c2' => 3],
            'total_score' => 75,
            'graded_at' => now(),
        ];
    }
}
