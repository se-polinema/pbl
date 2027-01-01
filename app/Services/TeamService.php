<?php

namespace App\Services;

use App\Enums\BlockStatus;
use App\Enums\ProjectSharingMode;
use App\Enums\ProjectStatus;
use App\Enums\TeamJoinMode;
use App\Enums\TeamRole;
use App\Enums\TeamStatus;
use App\Models\Enrollment;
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
        // A student's team is of their class; a team made by staff gets one with its first student.
        $classGroupId = null;

        if ($creator->hasRole('student')) {
            $classGroupId = $this->classOf($block->id, $creator);
            if ($classGroupId === null) {
                throw new \DomainException('Anda tidak terdaftar pada blok PBL ini.');
            }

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
            'class_group_id' => $classGroupId,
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

        $classGroupId = $this->classOf($team->pbl_block_id, $student);
        if ($classGroupId === null) {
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

        // Last, so that a refused request gives the team no class.
        $this->claimClass($team, $classGroupId, 'Tim ini milik kelas lain.');

        return TeamMember::create([
            'team_id'   => $team->id,
            'user_id'   => $student->id,
            'role'      => $this->roleFor($team),
            'joined_at' => now(),
        ]);
    }

    /** An active team takes a member only from who coordinates the block, with a reason (D74). */
    public function assignMember(Team $team, User $student, User $assigner, ?string $reason = null): TeamMember
    {
        $active = $team->status === TeamStatus::Active;

        if ($active) {
            if ($team->block->status === BlockStatus::Completed || !app(Scope::class)->coordinates($assigner, $team->block)) {
                throw new \DomainException('Hanya koordinator blok yang dapat menambahkan anggota ke tim yang sudah aktif.');
            }
            if (trim((string) $reason) === '') {
                throw new \DomainException('Alasan wajib diisi untuk tim yang sudah aktif.');
            }
        } elseif (!$assigner->isAdmin() && !app(Scope::class)->manages($assigner, $team->block)) {
            throw new \DomainException('Hanya dosen atau koordinator yang dapat menambahkan anggota secara manual.');
        }

        $classGroupId = $this->classOf($team->pbl_block_id, $student);
        if ($classGroupId === null) {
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

        if ($team->status === TeamStatus::Completed) {
            throw new \DomainException('Tim tidak lagi menerima anggota baru.');
        }

        // Last, so that a refused request gives the team no class.
        $this->claimClass($team, $classGroupId, 'Mahasiswa berasal dari kelas lain.');

        $member = TeamMember::create([
            'team_id'   => $team->id,
            'user_id'   => $student->id,
            'role'      => $this->roleFor($team),
            'joined_at' => now(),
        ]);

        if ($active) {
            activity()->performedOn($team)->causedBy($assigner)
                ->withProperties(['user_id' => $student->id, 'reason' => trim($reason)])
                ->log('team member added');
        }

        return $member;
    }

    /**
     * The students assignMember() would accept: enrolled, in no team of the
     * block, and of the team's class when it has one.
     *
     * @return list<array{value: string, label: string}>
     */
    public function assignableStudents(Team $team): array
    {
        if ($team->isFull()) {
            return [];
        }

        return Enrollment::with(['user:id,name,nim', 'classGroup:id,name'])
            ->where('pbl_block_id', $team->pbl_block_id)
            ->when($team->class_group_id, fn ($q, $classId) => $q->where('class_group_id', $classId))
            ->whereNotIn('user_id', TeamMember::whereHas('team', fn ($q) => $q->where('pbl_block_id', $team->pbl_block_id))->select('user_id'))
            ->get()
            ->filter(fn (Enrollment $enrollment) => $enrollment->user !== null)
            ->sortBy('user.name')
            ->map(fn (Enrollment $enrollment) => [
                'value' => $enrollment->user_id,
                'label' => implode(', ', array_filter([
                    $enrollment->user->name ?? '(no name yet)',
                    $enrollment->user->nim,
                    $team->class_group_id ? null : $enrollment->classGroup?->name,
                ])),
            ])
            ->values()
            ->all();
    }

    /**
     * The projects assignProject() would accept, the team's own one left out.
     *
     * @return list<array{value: string, label: string}>
     */
    public function assignableProjects(Team $team): array
    {
        return Project::where('pbl_block_id', $team->pbl_block_id)
            ->whereIn('status', [ProjectStatus::Approved, ProjectStatus::Active])
            ->when($team->project_id, fn ($q, $own) => $q->whereKeyNot($own))
            ->withCount(['teams' => fn ($q) => $q->whereKeyNot($team->id)])
            ->orderBy('title')
            ->get()
            ->filter(fn (Project $project) => $project->teams_count < ($project->sharing_mode === ProjectSharingMode::Exclusive ? 1 : $project->max_teams))
            ->map(fn (Project $project) => ['value' => $project->id, 'label' => $project->title])
            ->values()
            ->all();
    }

    /** Whether the team has no class yet or the student's (PRD-16 CLS-3). */
    public function acceptsClassOf(Team $team, User $student): bool
    {
        return $team->class_group_id === null || $team->class_group_id === $this->classOf($team->pbl_block_id, $student);
    }

    /** The first to join a team that leave emptied leads it. */
    private function roleFor(Team $team): TeamRole
    {
        return ! $team->members()->exists() && $team->formerMembers()->exists() ? TeamRole::Leader : TeamRole::Member;
    }

    private function classOf(string $blockId, User $student): ?string
    {
        return Enrollment::where('pbl_block_id', $blockId)->where('user_id', $student->id)->value('class_group_id');
    }

    private function claimClass(Team $team, string $classGroupId, string $refusal): void
    {
        // Conditional, so that two first members of different classes cannot both get in.
        Team::whereKey($team->id)->whereNull('class_group_id')->update(['class_group_id' => $classGroupId]);

        $team->class_group_id = Team::whereKey($team->id)->value('class_group_id');
        $team->syncOriginalAttribute('class_group_id');

        if ($team->class_group_id !== $classGroupId) {
            throw new \DomainException($refusal);
        }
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
