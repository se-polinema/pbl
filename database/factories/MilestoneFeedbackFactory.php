<?php

namespace Database\Factories;

use App\Enums\FeedbackStatus;
use App\Models\Milestone;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MilestoneFeedbackFactory extends Factory
{
    public function definition(): array
    {
        return [
            'milestone_id' => Milestone::factory(),
            'team_id' => Team::factory(),
            'given_by_id' => User::factory(),
            'content' => $this->faker->sentence(),
            'status' => FeedbackStatus::Open,
        ];
    }
}
