<?php

namespace Database\Factories;

use App\Models\DeliverableTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChecklistItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'deliverable_template_id' => DeliverableTemplate::factory(),
            'label' => $this->faker->sentence(3),
            'sort_order' => 1,
        ];
    }
}
