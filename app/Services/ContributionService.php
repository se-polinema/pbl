<?php

namespace App\Services;

use App\Enums\ContributionScope;
use App\Enums\EvidenceType;
use App\Enums\EvidenceVerificationStatus;
use App\Enums\TaskColumn;
use App\Models\Contribution;
use App\Models\LogbookActivity;
use App\Models\LogbookEvidence;
use App\Models\Milestone;
use App\Models\PeerAssessment;
use App\Models\SelfAssessment;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Collection;

class ContributionService
{
    public function recompute(Team $team, ?Milestone $milestone = null): void
    {
        $members = $team->users()->get();
        $scope   = $milestone ? ContributionScope::PerMilestone : ContributionScope::Overall;

        // Grouped, so that the number of queries does not grow with the team.
        $ofMilestone = fn ($query, string $column = 'logbooks.milestone_id') => $query->when($milestone, fn ($q) => $q->where($column, $milestone->id));
        $counted = fn ($query) => $ofMilestone($query
            ->where('logbooks.team_id', $team->id)
            ->whereIn('logbooks.status', LogbookStats::COUNTED)
            ->whereNull('logbooks.deleted_at'));

        // Hours count from submission; a week awaiting revision is held back (LOG-34).
        $hours = $counted(LogbookActivity::query()->join('logbooks', 'logbooks.id', '=', 'logbook_activities.logbook_id'))
            ->groupBy('logbooks.user_id')
            ->selectRaw('logbooks.user_id, sum(logbook_activities.hours) as total')
            ->pluck('total', 'user_id');
        $commits = $counted(LogbookEvidence::query()->join('logbooks', 'logbooks.id', '=', 'logbook_evidences.logbook_id'))
            ->where('type', EvidenceType::GitCommit)
            ->where('verification_status', EvidenceVerificationStatus::Verified)
            ->groupBy('logbooks.user_id')
            ->selectRaw('logbooks.user_id, count(*) as total')
            ->pluck('total', 'user_id');
        $tasks = $ofMilestone(Task::where('team_id', $team->id)->where('column', TaskColumn::Done), 'milestone_id')
            ->groupBy('assigned_to_id')
            ->selectRaw('assigned_to_id, count(*) as total')
            ->pluck('total', 'assigned_to_id');

        $activityRaws = [];
        foreach ($members as $member) {
            $activityRaws[$member->id] = (float) ($hours[$member->id] ?? 0)
                + (int) ($commits[$member->id] ?? 0) * 2
                + (int) ($tasks[$member->id] ?? 0) * 3;
        }

        $avgActivityRaw = count($activityRaws) > 0
            ? array_sum($activityRaws) / count($activityRaws)
            : 1;
        if ($avgActivityRaw == 0) {
            $avgActivityRaw = 1;
        }

        foreach ($members as $member) {
            $logbookHours = (float) ($hours[$member->id] ?? 0);
            $verifiedCommits = (int) ($commits[$member->id] ?? 0);
            $tasksCompleted = (int) ($tasks[$member->id] ?? 0);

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

            // updateOrCreate retries on the unique key when two recomputations run at once.
            Contribution::updateOrCreate(
                [
                    'team_id'      => $team->id,
                    'user_id'      => $member->id,
                    'milestone_id' => $milestone?->id,
                    'scope'        => $scope,
                ],
                [
                    'logbook_hours'       => $logbookHours,
                    'verified_commits'    => $verifiedCommits,
                    'tasks_completed'     => $tasksCompleted,
                    'peer_score'          => $peerScore,
                    'self_score'          => $selfScore,
                    'contribution_factor' => $factor,
                    'computed_at'         => now(),
                ]
            );
        }
    }

    /** Individual grade breakdown of every member, read from the stored contribution factors. */
    public function individualGrades(Team $team, float $projectGrade): Collection
    {
        return $team->users()->get()->map(fn (User $user) => [
            'user_id'             => $user->id,
            'name'                => $user->name,
            'project_grade'       => round($projectGrade, 2),
            'contribution_factor' => round($this->contributionFactor($team, $user), 4),
            'individual_grade'    => round($this->individualGrade($team, $user, $projectGrade), 2),
        ]);
    }

    public function individualGrade(Team $team, User $user, float $projectGrade): float
    {
        return min(100, $projectGrade * $this->contributionFactor($team, $user));
    }

    private function contributionFactor(Team $team, User $user): float
    {
        $contribution = Contribution::where('team_id', $team->id)
            ->where('user_id', $user->id)
            ->where('scope', ContributionScope::Overall)
            ->first();

        return $contribution ? (float) $contribution->contribution_factor : 1.0;
    }
}
