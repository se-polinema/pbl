<?php

namespace Database\Factories;

use App\Models\ClassGroup;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClassMemberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id'          => User::factory(),
            'class_group_id'   => ClassGroup::factory(),
            'academic_term_id' => fn (array $attributes) => ClassGroup::findOrFail($attributes['class_group_id'])->academic_term_id,
        ];
    }
}
