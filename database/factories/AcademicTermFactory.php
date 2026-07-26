<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class AcademicTermFactory extends Factory
{
    public function definition(): array
    {
        $year = $this->faker->numberBetween(2023, 2026);

        return [
            'code'          => $year . '/' . ($year + 1) . '-' . $this->faker->numberBetween(1, 2),
            'name'          => 'Ganjil ' . $year . '/' . ($year + 1),
            'semester_type' => 'ganjil',
            'academic_year' => $year,
            'start_date'    => $year . '-09-01',
            'end_date'      => ($year + 1) . '-01-31',
            'is_active'     => false,
        ];
    }
}
