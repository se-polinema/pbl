<?php

namespace Database\Factories;

use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectCommentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id'   => Project::factory(),
            'user_id'      => null,
            'visitor_name' => $this->faker->name(),
            'body'         => $this->faker->paragraph(),
            'status'       => 'pending',
            'moderated_at' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(['status' => 'approved', 'moderated_at' => now()]);
    }

    public function rejected(): static
    {
        return $this->state(['status' => 'rejected', 'moderated_at' => now()]);
    }
}
