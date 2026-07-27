<?php

namespace Database\Factories;

use App\Models\PblBlock;
use Illuminate\Database\Eloquent\Factories\Factory;

class MilestoneFactory extends Factory
{
    public function definition(): array
    {
        return [
            'pbl_block_id'          => PblBlock::factory(),
            'template_milestone_id' => null,
            'label'                 => $this->faker->words(2, true),
            'due_date'              => '2025-09-29',
            'week_offset'           => 4,
            'sort_order'            => 1,
            'is_gate'               => false,
            'is_proposal'           => false,
            'is_defense'            => false,
            'approval_required'     => false,
            'weight'                => 15,
            'status'                => 'upcoming',
        ];
    }
}
