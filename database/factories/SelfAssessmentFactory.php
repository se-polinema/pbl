<?php

namespace Database\Factories;

use App\Models\Milestone;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class SelfAssessmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'milestone_id' => Milestone::factory(),
            'user_id' => User::factory(),
            'team_id' => Team::factory(),
            'responses' => ['contribution' => 3, 'communication' => 3, 'quality' => 3],
            'total_score' => 75,
            'submitted_at' => now(),
        ];
    }
}
