<?php

namespace App\Jobs;

use App\Models\Logbook;
use App\Services\EvidenceVerifier;
use App\Support\Access\ClosedTerms;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Checks the commit evidence of a submitted logbook against the git host. */
class VerifyLogbookEvidence implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Seconds between attempts when the host cannot be reached. */
    public array $backoff = [60, 300];

    public function __construct(public Logbook $logbook) {}

    public function handle(EvidenceVerifier $verifier): void
    {
        // The term may have been closed while the job waited.
        if (app(ClosedTerms::class)->covers([$this->logbook])) {
            return;
        }

        $verifier->verifyLogbook($this->logbook);
    }
}
