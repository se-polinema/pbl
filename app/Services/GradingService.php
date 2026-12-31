<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\CplAttainment;
use App\Models\CpmkAttainment;
use App\Models\Deliverable;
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
        Deliverable $deliverable,
        array   $scores,
        ?string $feedback = null
    ): Assessment {
        $scope = app(Scope::class);

        if ($rubric->pbl_block_id !== $team->pbl_block_id || ! $scope->teachesCourse($evaluator, $team->block, $rubric->course_id)) {
            throw new \DomainException('Only the lecturer of the rubric\'s course in this block can grade with it.');
        }

        if ($deliverable->team_id !== $team->id) {
            throw new \DomainException('The deliverable does not belong to the graded team.');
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

        // A grade belongs to one deliverable. A soft deleted one still holds the unique key.
        $assessment = Assessment::withTrashed()->updateOrCreate(
            [
                'rubric_id'      => $rubric->id,
                'deliverable_id' => $deliverable->id,
                'evaluator_id'   => $evaluator->id,
            ],
            [
                'team_id'     => $team->id,
                'scores'      => $scores,
                'total_score' => $totalScore,
                'feedback'    => $feedback,
                'graded_at'   => now(),
            ]
        );

        // deleted_at is not fillable, so restoring takes its own call.
        if ($assessment->trashed()) {
            $assessment->restore();
        }

        $this->recomputeAttainments($team);

        return $assessment;
    }

    /**
     * A CPMK's score in one assessment is the weighted average of the criteria
     * mapped to it: the weights only rank those criteria against each other.
     * The team's CPMK attainment is the mean over its assessments, and a CPL is
     * the mean of the CPMK mapped to it. Rows nothing feeds any more are removed.
     */
    public function recomputeAttainments(Team $team): void
    {
        $assessments = $team->assessments()->with('rubric')->get();

        $cpmkScores = [];

        foreach ($assessments as $assessment) {
            foreach ($this->cpmkScoresOf($assessment) as $cpmkId => $score) {
                $cpmkScores[$cpmkId][] = $score;
            }
        }

        foreach ($cpmkScores as $cpmkId => $scores) {
            CpmkAttainment::updateOrCreate(
                ['team_id' => $team->id, 'cpmk_id' => $cpmkId],
                ['score' => round(array_sum($scores) / count($scores), 2), 'computed_at' => now()]
            );
        }

        $team->cpmkAttainments()->whereNotIn('cpmk_id', array_keys($cpmkScores))->delete();

        // CPL rollup
        $cpmkAttainments = $team->cpmkAttainments()->with('cpmk.cpls')->get();

        $cplScores = [];

        foreach ($cpmkAttainments as $attainment) {
            foreach ($attainment->cpmk->cpls as $cpl) {
                $cplScores[$cpl->id][] = $attainment->score;
            }
        }

        foreach ($cplScores as $cplId => $scores) {
            CplAttainment::updateOrCreate(
                ['team_id' => $team->id, 'cpl_id' => $cplId],
                ['score' => round(array_sum($scores) / count($scores), 2), 'computed_at' => now()]
            );
        }

        $team->cplAttainments()->whereNotIn('cpl_id', array_keys($cplScores))->delete();
    }

    /**
     * Criteria without a CPMK count towards the total score only, and a CPMK
     * whose criteria all weigh 0 is not assessed.
     *
     * @return array<string, float> CPMK id => score on a 0-100 scale
     */
    private function cpmkScoresOf(Assessment $assessment): array
    {
        $weightedSums = [];
        $weights      = [];

        foreach ($assessment->rubric->definition['criteria'] ?? [] as $criterion) {
            $cpmkId = $criterion['cpmk_id'] ?? null;
            $weight = $criterion['weight'] ?? 0;
            if (! $cpmkId || $weight <= 0) {
                continue;
            }

            $score = $assessment->scores[$criterion['id']] ?? 0;

            $weightedSums[$cpmkId] = ($weightedSums[$cpmkId] ?? 0) + $score * $weight;
            $weights[$cpmkId]      = ($weights[$cpmkId] ?? 0) + $weight;
        }

        $scores = [];
        foreach ($weightedSums as $cpmkId => $sum) {
            // (weighted_avg_on_4_scale / 4) * 100
            $scores[$cpmkId] = ($sum / $weights[$cpmkId]) * 25;
        }

        return $scores;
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
