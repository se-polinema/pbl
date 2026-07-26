<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class TeamFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->words(2, true);
        return [
            'pbl_block_id' => 1, // override in tests via forBlock() or state
            'project_id'   => null,
            'name'         => ucwords($name),
            'slug'         => Str::slug($name) . '-' . Str::random(4),
            'code'         => strtoupper($this->faker->lexify('T-??')),
            'status'       => 'forming',
            'max_members'  => 5,
            'join_mode'    => 'open',
        ];
    }

    public function active(): static
    {
        return $this->state(['status' => 'active']);
    }

    public function lecturerAssign(): static
    {
        return $this->state(['join_mode' => 'lecturer_assign']);
    }

    public function forBlock(int $blockId): static
    {
        return $this->state(['pbl_block_id' => $blockId]);
    }
}
