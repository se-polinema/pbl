<?php

namespace Database\Factories;

use App\Models\Repository;
use Illuminate\Database\Eloquent\Factories\Factory;

class CommitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'repository_id' => Repository::factory(),
            'hash' => sha1($this->faker->unique()->uuid()),
            'author_email' => $this->faker->safeEmail(),
            'author_name' => $this->faker->name(),
            'message' => $this->faker->sentence(),
            'committed_at' => now(),
        ];
    }
}
