<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use App\Models\Milestone;
use App\Models\PeerAssessment;
use App\Models\Reflection;
use App\Models\SelfAssessment;
use App\Models\Team;
use App\Models\User;

class PeerAssessmentService
{
    private array $criteria = [
        ['key' => 'contribution',  'weight' => 40],
        ['key' => 'communication', 'weight' => 30],
        ['key' => 'quality',       'weight' => 30],
    ];

    public function computeScore(array $responses): float
    {
        $totalWeight   = 0;
        $weightedScore = 0;

        foreach ($this->criteria as $criterion) {
            $score          = $responses[$criterion['key']] ?? 0;
            $weightedScore += $score * $criterion['weight'];
            $totalWeight   += $criterion['weight'];
        }

        if ($totalWeight === 0) {
            return 0.0;
        }

        return ($weightedScore / $totalWeight) * 25;
    }

    public function submitPeer(Milestone $milestone, User $evaluator, User $evaluatee, Team $team, array $responses): PeerAssessment
    {
        if ($evaluator->id === $evaluatee->id) {
            throw new \DomainException('Cannot rate yourself in peer assessment.');
        }

        $memberIds = $team->members()->pluck('user_id')->toArray();
        if (! in_array($evaluator->id, $memberIds)) {
            throw new \DomainException('Evaluator is not a member of this team.');
        }
        if (! in_array($evaluatee->id, $memberIds)) {
            throw new \DomainException('Evaluatee is not a member of this team.');
        }

        if ($milestone->pbl_block_id !== $team->pbl_block_id) {
            throw new \DomainException('Milestone does not belong to this team\'s block.');
        }

        foreach ($this->criteria as $criterion) {
            $score = $responses[$criterion['key']] ?? null;
            if ($score !== null && ($score < 1 || $score > 4)) {
                throw new \DomainException("Score for {$criterion['key']} must be between 1 and 4.");
            }
        }

        $totalScore = $this->computeScore($responses);

        return $this->restored(PeerAssessment::withTrashed()->updateOrCreate(
            ['milestone_id' => $milestone->id, 'evaluator_id' => $evaluator->id, 'evaluatee_id' => $evaluatee->id],
            [
                'team_id'      => $team->id,
                'responses'    => $responses,
                'total_score'  => $totalScore,
                'submitted_at' => now(),
            ]
        ));
    }

    public function submitSelf(Milestone $milestone, User $user, Team $team, array $responses): SelfAssessment
    {
        $memberIds = $team->members()->pluck('user_id')->toArray();
        if (! in_array($user->id, $memberIds)) {
            throw new \DomainException('User is not a member of this team.');
        }

        if ($milestone->pbl_block_id !== $team->pbl_block_id) {
            throw new \DomainException('Milestone does not belong to this team\'s block.');
        }

        foreach ($this->criteria as $criterion) {
            $score = $responses[$criterion['key']] ?? null;
            if ($score !== null && ($score < 1 || $score > 4)) {
                throw new \DomainException("Score for {$criterion['key']} must be between 1 and 4.");
            }
        }

        $totalScore = $this->computeScore($responses);

        return $this->restored(SelfAssessment::withTrashed()->updateOrCreate(
            ['milestone_id' => $milestone->id, 'user_id' => $user->id, 'team_id' => $team->id],
            [
                'responses'    => $responses,
                'total_score'  => $totalScore,
                'submitted_at' => now(),
            ]
        ));
    }

    public function submitReflection(Milestone $milestone, User $user, Team $team, array $responses): Reflection
    {
        foreach (['what_went_well', 'what_to_improve', 'learning_outcome'] as $key) {
            if (empty($responses[$key])) {
                throw new \DomainException("Field '{$key}' is required in reflection.");
            }
        }

        if (isset($responses['rating']) && ($responses['rating'] < 1 || $responses['rating'] > 5)) {
            throw new \DomainException('Rating must be between 1 and 5.');
        }

        return $this->restored(Reflection::withTrashed()->updateOrCreate(
            ['milestone_id' => $milestone->id, 'user_id' => $user->id, 'team_id' => $team->id],
            [
                'responses'    => $responses,
                'submitted_at' => now(),
            ]
        ));
    }

    /**
     * A resubmission reuses a soft-deleted row, so bring it back.
     * (`deleted_at` is not fillable, so the upsert cannot clear it.)
     *
     * @template TModel of PeerAssessment|SelfAssessment|Reflection
     *
     * @param  TModel  $row
     * @return TModel
     */
    private function restored(Model $row): Model
    {
        if ($row->trashed()) {
            $row->restore();
        }

        return $row;
    }

    public function completionStatus(Milestone $milestone, Team $team): array
    {
        $members     = $team->users()->get();
        $memberCount = $members->count();
        $result      = [];

        foreach ($members as $member) {
            $peerDone = false;
            if ($memberCount > 1) {
                $otherIds    = $members->where('id', '!=', $member->id)->pluck('id');
                $givenCount  = PeerAssessment::where('milestone_id', $milestone->id)
                    ->where('evaluator_id', $member->id)
                    ->where('team_id', $team->id)
                    ->whereIn('evaluatee_id', $otherIds)
                    ->count();
                $peerDone = $givenCount >= $otherIds->count();
            } else {
                $peerDone = true;
            }

            $selfDone = SelfAssessment::where('milestone_id', $milestone->id)
                ->where('user_id', $member->id)
                ->where('team_id', $team->id)
                ->exists();

            $reflectionDone = Reflection::where('milestone_id', $milestone->id)
                ->where('user_id', $member->id)
                ->where('team_id', $team->id)
                ->exists();

            $result[] = [
                'user_id'         => $member->id,
                'name'            => $member->name,
                'peer_done'       => $peerDone,
                'self_done'       => $selfDone,
                'reflection_done' => $reflectionDone,
            ];
        }

        return $result;
    }
}
