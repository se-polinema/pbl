<?php

namespace Database\Factories;

use App\Models\PblBlock;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProjectFactory extends Factory
{
    public function definition(): array
    {
        $title = $this->faker->sentence(4);
        return [
            'pbl_block_id'    => PblBlock::factory(),
            'proposed_by_id'  => null,
            'proposed_by_role' => 'lecturer',
            'mentor_id'       => null,
            'title'           => $title,
            'slug'            => Str::slug($title) . '-' . Str::random(6),
            'description'     => $this->faker->paragraph(),
            'type'            => 'internal',
            'sharing_mode'    => 'exclusive',
            'max_team_size'   => 5,
            'max_teams'       => 1,
            'status'          => 'approved',
            'visibility'      => 'private',
            'metadata'        => null,
        ];
    }
}
