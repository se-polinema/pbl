<?php

namespace Database\Factories;

use App\Models\ObeReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ObeReport>
 */
class ObeReportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pbl_block_id'        => \App\Models\PblBlock::factory(),
            'generated_by_id'     => \App\Models\User::factory(),
            'cpmk_summary'        => [],
            'cpl_summary'         => [],
            'eval_summary'        => ['block_avg' => 0, 'block_count' => 0, 'lecturer_evals' => []],
            'improvement_actions' => null,
            'status'              => 'draft',
            'finalized_at'        => null,
        ];
    }
}
