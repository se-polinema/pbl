<?php

namespace Database\Factories;

use App\Models\Milestone;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LogbookFactory extends Factory
{
    public function definition(): array
    {
        return [
            'team_id'      => Team::factory(),
            'user_id'      => User::factory(),
            'milestone_id' => Milestone::factory(),
            'week'         => 1,
            'activity'     => $this->faker->paragraph(),
            'hours'        => 3.0,
            'status'       => 'draft',
        ];
    }
}
