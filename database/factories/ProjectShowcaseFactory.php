<?php

namespace Database\Factories;

use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectShowcaseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id'      => Project::factory(),
            'tagline'         => $this->faker->sentence(8),
            'story'           => [
                'problem'    => $this->faker->paragraph(),
                'solution'   => $this->faker->paragraph(),
                'impact'     => $this->faker->paragraph(),
                'tech_stack' => ['Laravel', 'Vue.js', 'PostgreSQL'],
            ],
            'cover_image_url' => null,
            'view_count'      => $this->faker->numberBetween(0, 500),
            'clap_count'      => $this->faker->numberBetween(0, 200),
            'published_at'    => now()->subDays($this->faker->numberBetween(1, 60)),
            'featured_at'     => null,
            'feature_order'   => null,
        ];
    }

    public function featured(): static
    {
        return $this->state(['featured_at' => now(), 'feature_order' => $this->faker->numberBetween(1, 10)]);
    }
}
