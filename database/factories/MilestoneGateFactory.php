<?php

namespace Database\Factories;

use App\Enums\GateStatus;
use App\Models\Milestone;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

class MilestoneGateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'milestone_id' => Milestone::factory(),
            'team_id' => Team::factory(),
            'status' => GateStatus::Pending,
        ];
    }
}
