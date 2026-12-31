<?php

namespace Database\Factories;

use App\Models\Cpmk;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

class CpmkAttainmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'cpmk_id' => Cpmk::factory(),
            'score' => 75,
            'computed_at' => now(),
        ];
    }
}
