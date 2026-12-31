<?php

namespace App\Services;

use App\Enums\ProjectSharingMode;
use App\Enums\ProjectStatus;
use App\Enums\TeamJoinMode;
use App\Enums\TeamRole;
use App\Enums\TeamStatus;
use App\Models\PblBlock;
use App\Models\Project;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Support\Access\Scope;
use Illuminate\Support\Str;

class TeamService
{
    public function create(PblBlock $block, User $creator, array $data): Team
    {
        if ($creator->hasRole('student')) {
            $alreadyInTeam = TeamMember::whereHas('team', fn($q) => $q->where('pbl_block_id', $block->id))
                ->where('user_id', $creator->id)
                ->exists();

            if ($alreadyInTeam) {
                throw new \DomainException('Anda sudah tergabung dalam tim lain di blok ini.');
            }
        }

        $maxMembers = 5;
        if (!empty($data['project_id'])) {
            $project = Project::find($data['project_id']);
            $maxMembers = $project?->max_team_size ?? 5;
        }
        $maxMembers = $data['max_members'] ?? $maxMembers;

        $slug = Str::limit(Str::slug($data['name']), 200, '') . '-' . Str::lower(Str::random(8));

        $team = Team::create([
            'pbl_block_id' => $block->id,
            'project_id'   => $data['project_id'] ?? null,
            'name'         => $data['name'],
            'slug'         => $slug,
            'code'         => $data['code'] ?? null,
            'status'       => TeamStatus::Forming,
            'max_members'  => $maxMembers,
            'join_mode'    => $data['join_mode'] ?? TeamJoinMode::Open,
        ]);

        TeamMember::create([
            'team_id'   => $team->id,
            'user_id'   => $creator->id,
            'role'      => TeamRole::Leader,
            'joined_at' => now(),
        ]);

        return $team;
    }

    public function join(Team $team, User $student): TeamMember
    {
        if ($team->join_mode !== TeamJoinMode::Open) {
            throw new \DomainException('Tim ini tidak menerima anggota secara mandiri. Hubungi dosen untuk pendaftaran.');
        }

        $enrolled = \App\Models\Enrollment::where('pbl_block_id', $team->pbl_block_id)
            ->where('user_id', $student->id)
            ->exists();
        if (!$enrolled) {
            throw new \DomainException('Anda tidak terdaftar pada blok PBL ini.');
        }

        $alreadyInTeam = TeamMember::whereHas('team', fn($q) => $q->where('pbl_block_id', $team->pbl_block_id))
            ->where('user_id', $student->id)
            ->exists();
        if ($alreadyInTeam) {
            throw new \DomainException('Anda sudah tergabung dalam tim lain di blok ini.');
        }

        if ($team->isFull()) {
            throw new \DomainException('Tim sudah penuh.');
        }

        if ($team->status !== TeamStatus::Forming) {
            throw new \DomainException('Tim tidak lagi menerima anggota baru.');
        }

        return TeamMember::create([
            'team_id'   => $team->id,
            'user_id'   => $student->id,
            'role'      => TeamRole::Member,
            'joined_at' => now(),
        ]);
    }

    public function assignMember(Team $team, User $student, User $assigner): TeamMember
    {
        if (!$assigner->isAdmin() && !app(Scope::class)->manages($assigner, $team->block)) {
            throw new \DomainException('Hanya dosen atau koordinator yang dapat menambahkan anggota secara manual.');
        }

        $enrolled = \App\Models\Enrollment::where('pbl_block_id', $team->pbl_block_id)
            ->where('user_id', $student->id)
            ->exists();
        if (!$enrolled) {
            throw new \DomainException('Mahasiswa tidak terdaftar pada blok PBL ini.');
        }

        $alreadyInTeam = TeamMember::whereHas('team', fn($q) => $q->where('pbl_block_id', $team->pbl_block_id))
            ->where('user_id', $student->id)
            ->exists();
        if ($alreadyInTeam) {
            throw new \DomainException('Mahasiswa sudah tergabung dalam tim lain di blok ini.');
        }

        if ($team->isFull()) {
            throw new \DomainException('Tim sudah penuh.');
        }

        if ($team->status !== TeamStatus::Forming) {
            throw new \DomainException('Tim tidak lagi menerima anggota baru.');
        }

        return TeamMember::create([
            'team_id'   => $team->id,
            'user_id'   => $student->id,
            'role'      => TeamRole::Member,
            'joined_at' => now(),
        ]);
    }

    public function removeMember(Team $team, User $student): void
    {
        $member = TeamMember::where('team_id', $team->id)
            ->where('user_id', $student->id)
            ->firstOrFail();

        $memberCount = $team->members()->count();

        if ($member->role === TeamRole::Leader && $memberCount === 1) {
            throw new \DomainException('Tidak dapat menghapus leader satu-satunya. Bubarkan tim terlebih dahulu.');
        }

        if ($member->role === TeamRole::Leader && $memberCount > 1) {
            // Promote earliest-joined non-leader member
            $nextLeader = $team->members()
                ->where('user_id', '!=', $student->id)
                ->orderBy('joined_at')
                ->orderBy('id')
                ->first();

            if ($nextLeader) {
                $nextLeader->update(['role' => TeamRole::Leader]);
            }
        }

        $member->delete();
    }

    public function transferLeadership(Team $team, User $newLeader): void
    {
        $newMember = TeamMember::where('team_id', $team->id)
            ->where('user_id', $newLeader->id)
            ->first();

        if (!$newMember) {
            throw new \DomainException('Pengguna bukan anggota tim ini.');
        }

        if ($newMember->role === TeamRole::Leader) {
            return; // already leader
        }

        // Demote current leader
        TeamMember::where('team_id', $team->id)
            ->where('role', TeamRole::Leader)
            ->update(['role' => TeamRole::Member]);

        $newMember->update(['role' => TeamRole::Leader]);
    }

    public function assignProject(Team $team, Project $project): void
    {
        if ($project->pbl_block_id !== $team->pbl_block_id) {
            throw new \DomainException('Proyek tidak berasal dari blok PBL yang sama.');
        }

        if (!in_array($project->status, [ProjectStatus::Approved, ProjectStatus::Active])) {
            throw new \DomainException('Proyek belum disetujui.');
        }

        if ($project->sharing_mode === ProjectSharingMode::Exclusive) {
            $taken = Team::where('project_id', $project->id)
                ->where('id', '!=', $team->id)
                ->whereNull('deleted_at')
                ->exists();
            if ($taken) {
                throw new \DomainException('Proyek ini sudah diambil oleh tim lain (mode eksklusif).');
            }
        } else {
            $currentTeamCount = Team::where('project_id', $project->id)
                ->where('id', '!=', $team->id)
                ->whereNull('deleted_at')
                ->count();
            if ($currentTeamCount >= $project->max_teams) {
                throw new \DomainException('Proyek ini sudah mencapai batas maksimum tim.');
            }
        }

        $team->update([
            'project_id' => $project->id,
            'status'     => TeamStatus::Active,
        ]);
    }

    public function unassignProject(Team $team): void
    {
        $team->update([
            'project_id' => null,
            'status'     => TeamStatus::Forming,
        ]);
    }
}
