<?php

namespace Database\Factories;

use App\Models\Logbook;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LogbookReviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'logbook_id' => Logbook::factory()->submitted(),
            'reviewer_id' => User::factory(),
            'version' => 1,
            'comment' => 'Noted',
        ];
    }
}
