<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TeamMemberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'team_id'   => Team::factory(),
            'user_id'   => User::factory(),
            'role'      => 'member',
            'joined_at' => now(),
        ];
    }

    public function leader(): static
    {
        return $this->state(['role' => 'leader']);
    }
}
