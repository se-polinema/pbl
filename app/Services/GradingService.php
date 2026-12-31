<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\CplAttainment;
use App\Models\CpmkAttainment;
use App\Models\Rubric;
use App\Models\Team;
use App\Models\User;
use App\Support\Access\Scope;

class GradingService
{
    public function computeTotalScore(Rubric $rubric, array $scores): float
    {
        $criteria    = $rubric->definition['criteria'] ?? [];
        $totalWeight = 0;
        $weightedSum = 0;

        foreach ($criteria as $criterion) {
            $weight       = $criterion['weight'] ?? 0;
            $score        = $scores[$criterion['id']] ?? 0;
            $totalWeight += $weight;
            $weightedSum += $score * $weight;
        }

        if ($totalWeight === 0) {
            return 0.0;
        }

        // (weighted_avg_on_4_scale / 4) * 100
        return round(($weightedSum / $totalWeight) * 25, 2);
    }

    public function grade(
        Rubric  $rubric,
        Team    $team,
        User    $evaluator,
        array   $scores,
        ?string $feedback = null,
        ?int    $deliverableId = null
    ): Assessment {
        $scope = app(Scope::class);

        if ($rubric->pbl_block_id !== $team->pbl_block_id || ! $scope->teachesCourse($evaluator, $team->block, $rubric->course_id)) {
            throw new \DomainException('Only the lecturer of the rubric\'s course in this block can grade with it.');
        }

        $criteriaIds = collect($rubric->definition['criteria'] ?? [])->pluck('id')->all();

        foreach (array_keys($scores) as $id) {
            if (! in_array($id, $criteriaIds, true)) {
                throw new \DomainException("Criterion '{$id}' does not exist in this rubric.");
            }
        }

        foreach ($scores as $id => $value) {
            if (! is_int($value) || $value < 1 || $value > 4) {
                throw new \DomainException("Score for criterion '{$id}' must be an integer between 1 and 4.");
            }
        }

        $totalScore = $this->computeTotalScore($rubric, $scores);

        $assessment = Assessment::updateOrCreate(
            [
                'rubric_id'    => $rubric->id,
                'team_id'      => $team->id,
                'evaluator_id' => $evaluator->id,
            ],
            [
                'deliverable_id' => $deliverableId,
                'scores'         => $scores,
                'total_score'    => $totalScore,
                'feedback'       => $feedback,
                'graded_at'      => now(),
            ]
        );

        $this->recomputeAttainments($team);

        return $assessment;
    }

    public function recomputeAttainments(Team $team): void
    {
        $assessments = $team->assessments()
            ->with(['rubric.course.cpmks.cpls'])
            ->whereNull('deleted_at')
            ->get();

        $cpmkScores = [];
        $cpmkCount  = [];

        foreach ($assessments as $assessment) {
            $rubric   = $assessment->rubric;
            $criteria = $rubric->definition['criteria'] ?? [];

            $totalWeight = array_sum(array_column($criteria, 'weight'));
            if ($totalWeight === 0) {
                continue;
            }

            foreach ($criteria as $criterion) {
                $cpmkId = $criterion['cpmk_id'] ?? null;
                if (! $cpmkId) {
                    continue;
                }

                $score  = $assessment->scores[$criterion['id']] ?? 0;
                $weight = $criterion['weight'] ?? 0;

                $attainmentContrib = ($score / 4) * 100 * ($weight / $totalWeight);

                $cpmkScores[$cpmkId] = ($cpmkScores[$cpmkId] ?? 0) + $attainmentContrib;
                $cpmkCount[$cpmkId]  = ($cpmkCount[$cpmkId] ?? 0) + 1;
            }
        }

        foreach ($cpmkScores as $cpmkId => $total) {
            $avg = $total / $cpmkCount[$cpmkId];
            CpmkAttainment::updateOrCreate(
                ['team_id' => $team->id, 'cpmk_id' => $cpmkId],
                ['score' => round($avg, 2), 'computed_at' => now()]
            );
        }

        // CPL rollup
        $cpmkAttainments = $team->cpmkAttainments()->with('cpmk.cpls')->get();

        $cplScores = [];
        $cplCount  = [];

        foreach ($cpmkAttainments as $attainment) {
            foreach ($attainment->cpmk->cpls as $cpl) {
                $cplScores[$cpl->id] = ($cplScores[$cpl->id] ?? 0) + $attainment->score;
                $cplCount[$cpl->id]  = ($cplCount[$cpl->id] ?? 0) + 1;
            }
        }

        foreach ($cplScores as $cplId => $total) {
            $avg = $total / $cplCount[$cplId];
            CplAttainment::updateOrCreate(
                ['team_id' => $team->id, 'cpl_id' => $cplId],
                ['score' => round($avg, 2), 'computed_at' => now()]
            );
        }
    }

    public function integratedProjectScore(Team $team): float
    {
        $milestones = $team->block->milestones()->get();
        $total      = 0.0;

        foreach ($milestones as $milestone) {
            $deliverableIds = $milestone->deliverables()
                ->where('team_id', $team->id)
                ->pluck('id');

            if ($deliverableIds->isEmpty()) {
                continue;
            }

            $avgScore = Assessment::whereIn('deliverable_id', $deliverableIds)
                ->whereNull('deleted_at')
                ->avg('total_score');

            if ($avgScore === null) {
                continue;
            }

            $total += ($milestone->weight / 100) * $avgScore;
        }

        return round($total, 2);
    }
}
