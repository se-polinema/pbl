<?php

namespace App\Services;

use App\Models\Logbook;
use App\Models\LogbookEvidence;
use App\Models\Milestone;
use App\Models\Team;
use App\Models\User;

class LogbookService
{
    public function create(Team $team, User $student, Milestone $milestone, array $data): Logbook
    {
        $isMember = $team->members()->where('user_id', $student->id)->exists();
        if (! $isMember) {
            throw new \DomainException("User is not a member of this team.");
        }

        return Logbook::create([
            'team_id'      => $team->id,
            'user_id'      => $student->id,
            'milestone_id' => $milestone->id,
            'week'         => $data['week'],
            'activity'     => $data['activity'],
            'hours'        => $data['hours'],
            'status'       => 'draft',
        ]);
    }

    public function addEvidence(Logbook $logbook, array $evidence): LogbookEvidence
    {
        if ($logbook->locked_at !== null) {
            throw new \DomainException("Logbook entry is locked.");
        }

        if ($evidence['type'] === 'git_commit' && empty($evidence['commit_hash'])) {
            throw new \DomainException("commit_hash required for git_commit evidence.");
        }

        return LogbookEvidence::create([
            'logbook_id'  => $logbook->id,
            'type'        => $evidence['type'],
            'ref'         => $evidence['ref'] ?? null,
            'commit_hash' => $evidence['commit_hash'] ?? null,
            'provider'    => $evidence['provider'] ?? null,
        ]);
    }

    public function submit(Logbook $logbook, EvidenceVerifier $verifier): Logbook
    {
        if ($logbook->status !== 'draft') {
            throw new \DomainException("Only draft logbooks can be submitted.");
        }

        if ($logbook->evidences()->count() === 0) {
            throw new \DomainException("At least one evidence is required before submitting.");
        }

        $logbook->update([
            'status'       => 'submitted',
            'submitted_at' => now(),
            'locked_at'    => now(),
        ]);

        $verifier->verifyLogbook($logbook);

        return $logbook->fresh();
    }

    public function verify(Logbook $logbook, User $lecturer): Logbook
    {
        if ($logbook->status !== 'submitted') {
            throw new \DomainException("Only submitted logbooks can be verified.");
        }

        $logbook->update([
            'status'         => 'verified',
            'verified_at'    => now(),
            'verified_by_id' => $lecturer->id,
        ]);

        $logbook->fresh()->user->notify(new \App\Notifications\LogbookVerified($logbook));

        return $logbook->fresh();
    }

    public function reject(Logbook $logbook, User $lecturer, string $reason): Logbook
    {
        $logbook->update([
            'status'           => 'rejected',
            'rejection_reason' => $reason,
            'verified_by_id'   => $lecturer->id,
        ]);

        return $logbook->fresh();
    }
}
