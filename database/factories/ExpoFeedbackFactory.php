<?php

namespace Database\Factories;

use App\Models\ExpoFeedback;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExpoFeedback>
 */
class ExpoFeedbackFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id'      => Team::factory(),
            'visitor_name' => $this->faker->name(),
            'organization' => $this->faker->company(),
            'type'         => 'visitor',
            'rating'       => $this->faker->numberBetween(3, 5),
            'comment'      => $this->faker->sentence(),
            'submitted_at' => now(),
        ];
    }
}
