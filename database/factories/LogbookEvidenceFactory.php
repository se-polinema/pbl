<?php

namespace Database\Factories;

use App\Models\Logbook;
use Illuminate\Database\Eloquent\Factories\Factory;

class LogbookEvidenceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'logbook_id'          => Logbook::factory(),
            'type'                => 'url',
            'ref'                 => 'https://example.com',
            'commit_hash'         => null,
            'verification_status' => 'pending',
        ];
    }
}
