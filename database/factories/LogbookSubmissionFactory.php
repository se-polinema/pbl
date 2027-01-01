<?php

namespace Database\Factories;

use App\Models\Logbook;
use Illuminate\Database\Eloquent\Factories\Factory;

class LogbookSubmissionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'logbook_id' => Logbook::factory()->submitted(),
            'version' => 1,
            'submitted_at' => now(),
            'snapshot' => ['activities' => [], 'marks' => []],
        ];
    }
}
