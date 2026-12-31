<?php

namespace App\Services;

use App\Enums\EvidenceType;
use App\Enums\EvidenceVerificationStatus;
use App\Contracts\GitProvider;
use App\Models\Logbook;
use App\Models\LogbookEvidence;
use Carbon\Carbon;
use Illuminate\Support\Facades\Crypt;

class EvidenceVerifier
{
    public function __construct(private GitProvider $git) {}

    public function verifyGitCommit(LogbookEvidence $evidence, Logbook $logbook): LogbookEvidence
    {
        $team      = $logbook->team;
        $repo      = $team->repositories()->first();
        $milestone = $logbook->milestone;

        $checks = [
            'commit_exists' => false,
            'author_match'  => false,
            'in_window'     => false,
            'duplicate'     => false,
        ];

        if (! $repo) {
            $evidence->update(['verification_status' => EvidenceVerificationStatus::Failed, 'checks' => $checks]);
            return $evidence;
        }

        $token      = $repo->token_encrypted ? Crypt::decryptString($repo->token_encrypted) : null;
        $commitData = $this->git->getCommit($repo->url, $evidence->commit_hash, $token);

        if (! $commitData) {
            $evidence->update(['verification_status' => EvidenceVerificationStatus::Failed, 'checks' => $checks]);
            return $evidence;
        }

        $checks['commit_exists'] = true;

        $identityEmails         = $logbook->user->gitIdentities()->pluck('email')->toArray();
        $checks['author_match'] = in_array($commitData['author_email'], $identityEmails);

        $committedAt             = Carbon::parse($commitData['committed_at']);
        $windowStart             = Carbon::parse($milestone->due_date)->subDays(6)->startOfDay();
        $windowEnd               = Carbon::parse($milestone->due_date)->endOfDay();
        $checks['in_window']     = $committedAt->between($windowStart, $windowEnd);

        $checks['duplicate'] = LogbookEvidence::where('commit_hash', $evidence->commit_hash)
            ->whereHas('logbook', fn ($q) => $q->where('team_id', $team->id))
            ->where('id', '!=', $evidence->id)
            ->exists();

        $allPassed = $checks['commit_exists']
            && $checks['author_match']
            && $checks['in_window']
            && ! $checks['duplicate'];

        $evidence->update([
            'author_email'        => $commitData['author_email'],
            'committed_at'        => $committedAt,
            'verification_status' => $allPassed ? EvidenceVerificationStatus::Verified : EvidenceVerificationStatus::Failed,
            'checks'              => $checks,
        ]);

        return $evidence;
    }

    public function verifyLogbook(Logbook $logbook): void
    {
        foreach (
            $logbook->evidences()
                ->where('type', EvidenceType::GitCommit)
                ->where('verification_status', EvidenceVerificationStatus::Pending)
                ->get() as $evidence
        ) {
            $this->verifyGitCommit($evidence, $logbook);
        }
    }
}
