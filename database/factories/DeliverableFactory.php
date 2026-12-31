<?php

namespace Database\Factories;

use App\Enums\DeliverableStatus;
use App\Models\Milestone;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

class DeliverableFactory extends Factory
{
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'milestone_id' => Milestone::factory(),
            'title' => $this->faker->sentence(3),
            'status' => DeliverableStatus::Draft,
            'version' => 1,
        ];
    }
}
