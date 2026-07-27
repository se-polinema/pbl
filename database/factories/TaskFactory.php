<?php

namespace Database\Factories;

use App\Models\Milestone;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'team_id'        => Team::factory(),
            'milestone_id'   => Milestone::factory(),
            'title'          => $this->faker->sentence(4),
            'description'    => null,
            'column'         => 'todo',
            'sort_order'     => 0,
            'assigned_to_id' => null,
            'due_date'       => null,
            'priority'       => 'medium',
        ];
    }
}
