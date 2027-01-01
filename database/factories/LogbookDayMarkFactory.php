<?php

namespace Database\Factories;

use App\Models\Logbook;
use Illuminate\Database\Eloquent\Factories\Factory;

class LogbookDayMarkFactory extends Factory
{
    public function definition(): array
    {
        return [
            'logbook_id' => Logbook::factory(),
            'mark_date' => '2025-09-02',
            'reason' => 'sick',
        ];
    }
}
