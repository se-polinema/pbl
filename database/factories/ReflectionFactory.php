<?php

namespace Database\Factories;

use App\Models\Milestone;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReflectionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'milestone_id' => Milestone::factory(),
            'user_id' => User::factory(),
            'team_id' => Team::factory(),
            'responses' => ['what_went_well' => 'Baik', 'what_to_improve' => 'Waktu', 'learning_outcome' => 'Kerja tim'],
            'submitted_at' => now(),
        ];
    }
}
