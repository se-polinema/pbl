<?php

namespace App\Services\Originality;

use App\Enums\OriginalityStatus;
use App\Contracts\OriginalityProvider;
use App\Models\Deliverable;
use App\Models\OriginalityCheck;
use App\Models\Team;

class FakeOriginalityProvider implements OriginalityProvider
{
    private float $fakeScore = 12.5;

    public function withScore(float $score): static
    {
        $this->fakeScore = $score;
        return $this;
    }

    public function submit(Team $team, ?Deliverable $deliverable = null): OriginalityCheck
    {
        return OriginalityCheck::create([
            'team_id'        => $team->id,
            'deliverable_id' => $deliverable?->id,
            'provider'       => 'fake',
            'status'         => OriginalityStatus::Processing,
            'metadata'       => ['fake' => true],
        ]);
    }

    public function poll(OriginalityCheck $check): OriginalityCheck
    {
        $check->update([
            'status'     => OriginalityStatus::Completed,
            'score'      => $this->fakeScore,
            'report_url' => 'https://fake-originality.test/report/' . $check->id,
            'checked_at' => now(),
        ]);
        return $check->fresh();
    }
}
