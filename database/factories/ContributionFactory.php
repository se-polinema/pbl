<?php

namespace Database\Factories;

use App\Enums\ContributionScope;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContributionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'user_id' => User::factory(),
            'scope' => ContributionScope::Overall,
            'contribution_factor' => 1,
            'computed_at' => now(),
        ];
    }
}
