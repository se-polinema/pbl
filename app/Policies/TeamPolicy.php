<?php

namespace App\Policies;

use App\Enums\BlockStatus;
use App\Enums\TeamJoinMode;
use App\Enums\TeamStatus;
use App\Models\PblBlock;
use App\Models\Team;
use App\Models\User;

class TeamPolicy extends Policy
{
    public function viewAny(User $user): bool
    {
        return $user->roles->isNotEmpty();
    }

    public function view(User $user, Team $team): bool
    {
        return $this->teamOrReader($user, $team);
    }

    /** Students form teams only in self-formed mode. */
    public function create(User $user, PblBlock $block, ?TeamJoinMode $joinMode = null): bool
    {
        if ($this->adminOrManages($user, $block)) {
            return true;
        }

        return $user->isStudent() && $joinMode !== TeamJoinMode::LecturerAssign
            && $this->scope->isEnrolled($user, $block);
    }

    public function join(User $user, Team $team): bool
    {
        return $user->isStudent() && $this->formingSelfFormed($team)
            && $team->block !== null && $this->scope->isEnrolled($user, $team->block);
    }

    public function leave(User $user, Team $team): bool
    {
        return $this->studentMember($user, $team) && $this->formingSelfFormed($team);
    }

    /** Into an active team only those who coordinate the block, while it runs (D74). */
    public function assignMember(User $user, Team $team): bool
    {
        if ($team->status === TeamStatus::Active) {
            $block = $team->block;

            return $block !== null && $block->status !== BlockStatus::Completed && $this->scope->coordinates($user, $block);
        }

        return $this->adminOrManages($user, $team->block);
    }

    /** A leader removes others while the team is forming; leaving is its own action. */
    public function removeMember(User $user, Team $team, ?User $member = null): bool
    {
        if ($this->adminOrManages($user, $team->block)) {
            return true;
        }

        return $team->status === TeamStatus::Forming && $member?->id !== $user->id && $this->leads($user, $team);
    }

    public function assignProject(User $user, Team $team): bool
    {
        return $this->adminOrManages($user, $team->block) || $this->leads($user, $team);
    }

    public function transferLeadership(User $user, Team $team): bool
    {
        return $this->adminOrManages($user, $team->block) || $this->leads($user, $team);
    }

    private function leads(User $user, Team $team): bool
    {
        return $user->isStudent() && $this->scope->isTeamLeader($user, $team);
    }

    private function formingSelfFormed(Team $team): bool
    {
        return $team->status === TeamStatus::Forming && $team->join_mode === TeamJoinMode::Open;
    }
}
