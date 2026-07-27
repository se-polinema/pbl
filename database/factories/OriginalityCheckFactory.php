<?php

namespace Database\Factories;

use App\Models\OriginalityCheck;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OriginalityCheck>
 */
class OriginalityCheckFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id'  => Team::factory(),
            'provider' => 'manual',
            'status'   => 'pending',
        ];
    }
}
