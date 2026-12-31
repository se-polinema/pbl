<?php

namespace Database\Factories;

use App\Enums\RevisionRequestStatus;
use App\Models\Deliverable;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class RevisionRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'deliverable_id' => Deliverable::factory(),
            'requested_by_id' => User::factory(),
            'reason' => $this->faker->sentence(),
            'status' => RevisionRequestStatus::Open,
        ];
    }
}
