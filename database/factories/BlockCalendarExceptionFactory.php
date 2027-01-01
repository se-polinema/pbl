<?php

namespace Database\Factories;

use App\Models\PblBlock;
use Illuminate\Database\Eloquent\Factories\Factory;

class BlockCalendarExceptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'pbl_block_id' => PblBlock::factory(),
            'date_from' => '2025-10-06',
            'date_to' => '2025-10-10',
            'label' => 'Midterm examinations',
        ];
    }
}
