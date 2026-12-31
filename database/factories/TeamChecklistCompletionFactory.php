<?php

namespace Database\Factories;

use App\Models\ChecklistItem;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TeamChecklistCompletionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'checklist_item_id' => ChecklistItem::factory(),
            'team_id' => Team::factory(),
            'completed_by_id' => User::factory(),
            'completed_at' => now(),
        ];
    }
}
