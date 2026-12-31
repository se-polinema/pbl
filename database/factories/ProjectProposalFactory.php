<?php

namespace Database\Factories;

use App\Enums\ProposalStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectProposalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'proposer_id' => User::factory(),
            'proposer_role' => 'lecturer',
            'title' => $this->faker->sentence(4),
            'description' => $this->faker->paragraph(),
            'status' => ProposalStatus::Draft,
        ];
    }
}
