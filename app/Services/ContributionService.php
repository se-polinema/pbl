<?php

namespace App\Services;

use App\Models\Contribution;
use App\Models\Logbook;
use App\Models\LogbookEvidence;
use App\Models\Milestone;
use App\Models\PeerAssessment;
use App\Models\SelfAssessment;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;

class ContributionService
{
    public function recompute(Team $team, ?Milestone $milestone = null): void
    {
        $members = $team->users()->get();
        $scope   = $milestone ? 'per_milestone' : 'overall';

        // First pass: gather raw activity data for all members to compute avg_activity_raw
        $activityRaws = [];
        foreach ($members as $member) {
            $logbookHours = Logbook::where('team_id', $team->id)
                ->where('user_id', $member->id)
                ->where('status', 'verified')
                ->when($milestone, fn($q) => $q->where('milestone_id', $milestone->id))
                ->sum('hours');

            $verifiedCommits = LogbookEvidence::where('type', 'git_commit')
                ->where('verification_status', 'verified')
                ->whereHas('logbook', function ($q) use ($team, $member, $milestone) {
                    $q->where('team_id', $team->id)->where('user_id', $member->id);
                    if ($milestone) {
                        $q->where('milestone_id', $milestone->id);
                    }
                })
                ->count();

            $tasksCompleted = Task::where('team_id', $team->id)
                ->where('assigned_to_id', $member->id)
                ->where('column', 'done')
                ->when($milestone, fn($q) => $q->where('milestone_id', $milestone->id))
                ->count();

            $activityRaws[$member->id] = $logbookHours + $verifiedCommits * 2 + $tasksCompleted * 3;
        }

        $avgActivityRaw = count($activityRaws) > 0
            ? array_sum($activityRaws) / count($activityRaws)
            : 1;
        if ($avgActivityRaw == 0) {
            $avgActivityRaw = 1;
        }

        foreach ($members as $member) {
            $logbookHours = Logbook::where('team_id', $team->id)
                ->where('user_id', $member->id)
                ->where('status', 'verified')
                ->when($milestone, fn($q) => $q->where('milestone_id', $milestone->id))
                ->sum('hours');

            $verifiedCommits = LogbookEvidence::where('type', 'git_commit')
                ->where('verification_status', 'verified')
                ->whereHas('logbook', function ($q) use ($team, $member, $milestone) {
                    $q->where('team_id', $team->id)->where('user_id', $member->id);
                    if ($milestone) {
                        $q->where('milestone_id', $milestone->id);
                    }
                })
                ->count();

            $tasksCompleted = Task::where('team_id', $team->id)
                ->where('assigned_to_id', $member->id)
                ->where('column', 'done')
                ->when($milestone, fn($q) => $q->where('milestone_id', $milestone->id))
                ->count();

            $peerScore = PeerAssessment::where('evaluatee_id', $member->id)
                ->where('team_id', $team->id)
                ->when($milestone, fn($q) => $q->where('milestone_id', $milestone->id))
                ->avg('total_score');

            $selfScore = SelfAssessment::where('user_id', $member->id)
                ->where('team_id', $team->id)
                ->when($milestone, fn($q) => $q->where('milestone_id', $milestone->id))
                ->value('total_score');

            // Contribution factor formula
            $peerWeight      = 0.5;
            $selfWeight      = 0.2;
            $activityWeight  = 0.3;

            $peerComponent     = ($peerScore ?? 75) / 75;
            $selfComponent     = ($selfScore ?? 75) / 75;
            $activityRaw       = $activityRaws[$member->id];
            $activityComponent = $activityRaw / $avgActivityRaw;

            $factor = $peerWeight * $peerComponent
                + $selfWeight * $selfComponent
                + $activityWeight * $activityComponent;

            $factor = max(0.5, min(1.5, $factor));

            // Use scope column to disambiguate overall vs per-milestone records
            $existing = Contribution::where('team_id', $team->id)
                ->where('user_id', $member->id)
                ->where('scope', $scope)
                ->where('milestone_id', $milestone?->id)
                ->first();

            $data = [
                'logbook_hours'       => $logbookHours,
                'verified_commits'    => $verifiedCommits,
                'tasks_completed'     => $tasksCompleted,
                'peer_score'          => $peerScore,
                'self_score'          => $selfScore,
                'contribution_factor' => $factor,
                'computed_at'         => now(),
            ];

            if ($existing) {
                $existing->update($data);
            } else {
                Contribution::create(array_merge($data, [
                    'team_id'      => $team->id,
                    'user_id'      => $member->id,
                    'milestone_id' => $milestone?->id,
                    'scope'        => $scope,
                ]));
            }
        }
    }

    public function individualGrade(Team $team, User $user, float $projectGrade): float
    {
        $contribution = Contribution::where('team_id', $team->id)
            ->where('user_id', $user->id)
            ->where('scope', 'overall')
            ->first();

        $factor = $contribution ? (float) $contribution->contribution_factor : 1.0;

        return min(100, $projectGrade * $factor);
    }
}
