<?php

namespace Database\Factories;

use App\Enums\DeliverableVersionStatus;
use App\Models\Deliverable;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class DeliverableVersionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'deliverable_id' => Deliverable::factory(),
            'version' => 1,
            'submitted_by_id' => User::factory(),
            'status' => DeliverableVersionStatus::Submitted,
        ];
    }
}
