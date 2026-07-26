<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class DepartmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code'       => strtoupper($this->faker->unique()->lexify('???')),
            'name'       => $this->faker->company(),
            'short_name' => strtoupper($this->faker->unique()->lexify('??')),
            'description' => null,
        ];
    }
}
