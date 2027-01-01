<?php

namespace Database\Factories;

use App\Models\LogbookReview;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Factories\Factory;

class LogbookReviewRemarkFactory extends Factory
{
    public function definition(): array
    {
        return [
            'logbook_review_id' => LogbookReview::factory(),
            'logbook_activity_id' => (string) Str::uuid7(),
            'remark' => 'Say more',
        ];
    }
}
