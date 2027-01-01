<?php

namespace Database\Factories;

use App\Models\Logbook;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LogbookReviewExpectationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'logbook_id' => Logbook::factory()->submitted(),
            'lecturer_id' => User::factory(),
            'due_at' => now()->addDays(7),
            'state' => 'pending',
        ];
    }
}
