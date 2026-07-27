<?php

namespace Database\Factories;

use App\Models\Defense;
use App\Models\Milestone;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Defense>
 */
class DefenseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id'          => Team::factory(),
            'milestone_id'     => Milestone::factory(),
            'scheduled_at'     => now()->addDays(7),
            'location'         => 'Ruang Sidang A',
            'duration_minutes' => 60,
            'panel_user_ids'   => [],
            'status'           => 'scheduled',
        ];
    }
}
