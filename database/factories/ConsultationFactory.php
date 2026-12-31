<?php

namespace Database\Factories;

use App\Enums\ConsultationStatus;
use App\Models\Milestone;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ConsultationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'milestone_id' => Milestone::factory(),
            'lecturer_id' => User::factory(),
            'scheduled_at' => now()->addDays(3),
            'topic' => $this->faker->sentence(4),
            'status' => ConsultationStatus::Scheduled,
        ];
    }
}
