<?php

namespace Database\Factories;

use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Factories\Factory;

class AcademicTermFactory extends Factory
{
    public function definition(): array
    {
        $year = $this->faker->numberBetween(2023, 2026);

        return [
            // Append a random suffix so each factory call produces a unique code,
            // even when many blocks are created in a single test.
            'code'          => $year . '/' . ($year + 1) . '-' . $this->faker->numberBetween(1, 2) . '-' . Str::random(4),
            'name'          => 'Ganjil ' . $year . '/' . ($year + 1),
            'semester_type' => 'ganjil',
            'academic_year' => $year,
            'start_date'    => $year . '-09-01',
            'end_date'      => ($year + 1) . '-01-31',
            'is_active'     => false,
        ];
    }
}
