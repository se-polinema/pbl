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
            'week_start'   => '2025-09-01',
            'status'       => 'draft',
        ];
    }

    /** Submitted once, with the status the caller wants cached. */
    public function submitted(): static
    {
        return $this->state(['status' => 'submitted', 'submitted_at' => now()]);
    }
}
