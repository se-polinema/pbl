<?php

namespace Database\Factories;

use App\Enums\GitHost;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class GitIdentityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'provider' => GitHost::Github,
            'username' => $this->faker->userName(),
            'email' => $this->faker->safeEmail(),
        ];
    }
}
