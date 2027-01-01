<?php

namespace App\Services;

use App\Enums\EvidenceType;
use App\Enums\LogbookStatus;
use App\Jobs\VerifyLogbookEvidence;
use App\Models\Logbook;
use App\Models\LogbookEvidence;
use App\Models\Milestone;
use App\Models\Team;
use App\Models\User;
use App\Support\Access\Scope;

class LogbookService
{
    public function create(Team $team, User $student, Milestone $milestone, array $data): Logbook
    {
        if (! app(Scope::class)->isTeamMember($student, $team)) {
            throw new \DomainException("User is not a member of this team.");
        }

        return Logbook::create([
            'team_id'      => $team->id,
            'user_id'      => $student->id,
            'milestone_id' => $milestone->id,
            'week'         => $data['week'],
            'activity'     => $data['activity'],
            'hours'        => $data['hours'],
            'status'       => LogbookStatus::Draft,
        ]);
    }

    public function addEvidence(Logbook $logbook, array $evidence): LogbookEvidence
    {
        if ($logbook->locked_at !== null) {
            throw new \DomainException("Logbook entry is locked.");
        }

        $type = $evidence['type'] instanceof EvidenceType ? $evidence['type'] : EvidenceType::from($evidence['type']);

        if ($type === EvidenceType::GitCommit && empty($evidence['commit_hash'])) {
            throw new \DomainException("commit_hash required for git_commit evidence.");
        }

        return LogbookEvidence::create([
            'logbook_id'  => $logbook->id,
            'type'        => $type,
            'ref'         => $evidence['ref'] ?? null,
            'commit_hash' => $evidence['commit_hash'] ?? null,
            'provider'    => $evidence['provider'] ?? null,
        ]);
    }

    public function submit(Logbook $logbook): Logbook
    {
        if ($logbook->status !== LogbookStatus::Draft) {
            throw new \DomainException("Only draft logbooks can be submitted.");
        }

        if ($logbook->evidences()->count() === 0) {
            throw new \DomainException("At least one evidence is required before submitting.");
        }

        $logbook->update([
            'status'       => LogbookStatus::Submitted,
            'submitted_at' => now(),
            'locked_at'    => now(),
        ]);

        // Outbound calls do not belong in the web request (HARD-18).
        VerifyLogbookEvidence::dispatch($logbook);

        return $logbook->fresh();
    }

    public function verify(Logbook $logbook, User $lecturer): Logbook
    {
        if ($logbook->status !== LogbookStatus::Submitted) {
            throw new \DomainException("Only submitted logbooks can be verified.");
        }

        $logbook->update([
            'status'         => LogbookStatus::Verified,
            'verified_at'    => now(),
            'verified_by_id' => $lecturer->id,
        ]);

        $logbook->fresh()->user->notify(new \App\Notifications\LogbookVerified($logbook));

        return $logbook->fresh();
    }

    public function reject(Logbook $logbook, User $lecturer, string $reason): Logbook
    {
        if ($logbook->status !== LogbookStatus::Submitted) {
            throw new \DomainException('Only submitted logbooks can be rejected.');
        }

        $logbook->update([
            'status'           => LogbookStatus::Rejected,
            'rejection_reason' => $reason,
            'verified_by_id'   => $lecturer->id,
        ]);

        return $logbook->fresh();
    }
}
