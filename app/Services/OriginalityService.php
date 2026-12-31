<?php

namespace App\Services;

use App\Enums\OriginalityStatus;
use App\Contracts\OriginalityProvider;
use App\Models\Deliverable;
use App\Models\OriginalityCheck;
use App\Models\Team;

class OriginalityService
{
    public function __construct(private OriginalityProvider $provider) {}

    public function submitCheck(Team $team, ?Deliverable $deliverable = null): OriginalityCheck
    {
        return $this->provider->submit($team, $deliverable);
    }

    public function pollCheck(OriginalityCheck $check): OriginalityCheck
    {
        if ($check->status === OriginalityStatus::Completed) {
            return $check;
        }
        return $this->provider->poll($check);
    }

    public function latestCheck(Team $team): ?OriginalityCheck
    {
        return $team->originalityChecks()->latest()->first();
    }
}
