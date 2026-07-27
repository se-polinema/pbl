<?php

namespace App\Contracts;

use App\Models\Deliverable;
use App\Models\OriginalityCheck;
use App\Models\Team;

interface OriginalityProvider
{
    public function submit(Team $team, ?Deliverable $deliverable = null): OriginalityCheck;
    public function poll(OriginalityCheck $check): OriginalityCheck;
}
