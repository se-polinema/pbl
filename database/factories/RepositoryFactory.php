<?php

namespace Database\Factories;

use App\Enums\GitHost;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

class RepositoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'provider' => GitHost::Github,
            'url' => 'https://git.example.test/'.$this->faker->unique()->slug(),
            'default_branch' => 'main',
        ];
    }
}
