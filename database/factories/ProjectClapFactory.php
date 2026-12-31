<?php

namespace Database\Factories;

use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectClapFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'ip_hash' => hash('sha256', $this->faker->unique()->ipv4()),
            'clap_count' => 1,
            'last_clapped_at' => now(),
        ];
    }
}
