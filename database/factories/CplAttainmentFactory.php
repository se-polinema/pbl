<?php

namespace Database\Factories;

use App\Models\Cpl;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

class CplAttainmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'cpl_id' => Cpl::factory(),
            'score' => 75,
            'computed_at' => now(),
        ];
    }
}
