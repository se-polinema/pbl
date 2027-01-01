<?php

namespace Database\Factories;

use App\Enums\StudentStatus;
use App\Models\AcademicTerm;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class StudentTermStatusFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id'          => User::factory(),
            'academic_term_id' => AcademicTerm::factory(),
            'status'           => StudentStatus::OnLeave,
        ];
    }
}
