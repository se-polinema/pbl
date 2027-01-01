<?php

namespace Database\Factories;

use App\Models\Logbook;
use Illuminate\Database\Eloquent\Factories\Factory;

class LogbookActivityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'logbook_id' => Logbook::factory(),
            'activity_date' => '2025-09-01',
            'description' => 'Worked on the project',
            'hours' => 2,
        ];
    }
}
