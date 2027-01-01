<?php

namespace App\Policies;

use App\Models\Deliverable;
use App\Models\Team;
use App\Models\User;

class DeliverablePolicy extends Policy
{
    protected array $openWhenClosed = ['view', 'viewAny', 'download'];

    public function viewAny(User $user, Team $team): bool
    {
        return $this->teamOrReader($user, $team);
    }

    public function view(User $user, Deliverable $deliverable): bool
    {
        return $this->teamOrReader($user, $deliverable->team);
    }

    public function download(User $user, Deliverable $deliverable): bool
    {
        return $this->view($user, $deliverable);
    }

    public function create(User $user, Team $team): bool
    {
        return $this->studentMember($user, $team);
    }

    public function review(User $user, Deliverable $deliverable): bool
    {
        return $deliverable->team !== null && $this->scope->teachesTeam($user, $deliverable->team);
    }
}
