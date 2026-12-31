<?php

namespace Database\Factories;

use App\Models\ScheduleTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

class TemplateMilestoneFactory extends Factory
{
    public function definition(): array
    {
        return [
            'schedule_template_id' => ScheduleTemplate::factory(),
            'label' => $this->faker->words(2, true),
            'week_offset' => 4,
            'sort_order' => 1,
            'is_gate' => false,
            'is_proposal' => false,
            'is_defense' => false,
            'weight' => 25,
        ];
    }
}
