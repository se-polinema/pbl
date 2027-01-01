<?php

namespace App\Services;

use App\Enums\BlockStatus;
use App\Enums\StudentStatus;
use App\Enums\TeamRole;
use App\Models\Enrollment;
use App\Models\FormerTeamMember;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Records the status of a student in a term. Going on leave or
 * leaving takes them out of the unfinished blocks of that term: out of their
 * team and off the enrollment. What they handed in stays with the team (PRD-17).
 */
class StudentLeaveService
{
    public function __construct(
        private readonly ClassRosterService $roster,
        private readonly TeamService $teams,
        private readonly ContributionService $contributions,
    ) {}

    /** @param array<string, string> $leaders the new leader, by the id of a team the student leads */
    public function setStatus(User $student, string $programId, string $termId, StudentStatus $status, ?User $actor, ?string $note = null, array $leaders = []): void
    {
        DB::transaction(function () use ($student, $programId, $termId, $status, $actor, $note, $leaders) {
            $this->roster->setStatus($student, $termId, $status, $actor, $note);

            if (in_array($status, [StudentStatus::OnLeave, StudentStatus::Left], true)) {
                $this->withdraw($student, $termId, $programId, $actor, $leaders);
            }
        });
    }

    private function withdraw(User $student, string $termId, string $programId, ?User $actor, array $leaders): void
    {
        $unfinished = fn ($block) => $block
            ->where('academic_term_id', $termId)
            ->where('study_program_id', $programId)
            ->where('status', '!=', BlockStatus::Completed);

        $teams = Team::whereHas('block', $unfinished)
            ->whereHas('members', fn ($q) => $q->where('user_id', $student->id))
            ->get();

        foreach ($teams as $team) {
            $this->leaveTeam($team, $student, $actor, $leaders[$team->id] ?? null);
        }

        Enrollment::where('user_id', $student->id)->whereHas('pblBlock', $unfinished)->get()->each->delete();
    }

    private function leaveTeam(Team $team, User $student, ?User $actor, ?string $leaderId): void
    {
        $member = $team->members()->where('user_id', $student->id)->firstOrFail();

        if ($member->role === TeamRole::Leader && $leaderId !== null && $leaderId !== $student->id) {
            $this->teams->transferLeadership($team, User::findOrFail($leaderId));
        }

        FormerTeamMember::updateOrCreate(
            ['team_id' => $team->id, 'user_id' => $student->id],
            ['joined_at' => $member->joined_at, 'left_at' => now()],
        );

        // A team can be left with nobody: its work stays, and the next to join leads it.
        $team->members()->count() === 1 ? $member->delete() : $this->teams->removeMember($team, $student);

        activity()->performedOn($team)->causedBy($actor)
            ->withProperties(['user_id' => $student->id])
            ->log('team member left for leave');

        if ($team->contributions()->exists()) {
            $this->contributions->recompute($team);
        }
    }
}
