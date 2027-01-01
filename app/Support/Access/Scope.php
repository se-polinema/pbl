<?php

namespace App\Support\Access;

use App\Enums\BlockStatus;
use App\Enums\ProjectStatus;
use App\Enums\TeamJoinMode;
use App\Enums\TeamRole;
use App\Enums\TeamStatus;
use App\Models\BlockCourse;
use App\Models\BlockLecturer;
use App\Models\Enrollment;
use App\Models\PblBlock;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The scope rules of PRD-02 (AUTH-9 to AUTH-14), in one place for policies,
 * services and list queries.
 */
class Scope
{
    /** Projects a student of the block may see without having proposed them. */
    public const APPROVED_PROJECT_STATUSES = [ProjectStatus::Approved, ProjectStatus::Active, ProjectStatus::Completed];

    public function isBlockLecturer(User $user, PblBlock $block): bool
    {
        return $user->isLecturer() && $this->memo("lecturer:{$user->id}:{$block->id}", fn () => BlockLecturer::where('pbl_block_id', $block->id)
            ->where('user_id', $user->id)
            ->exists());
    }

    public function isCourseLecturer(User $user, BlockCourse $blockCourse): bool
    {
        return $user->isLecturer() && $this->memo("course:{$user->id}:{$blockCourse->id}", fn () => BlockLecturer::where('pbl_block_id', $blockCourse->pbl_block_id)
            ->where('course_id', $blockCourse->course_id)
            ->where('user_id', $user->id)
            ->exists());
    }

    /** Course lecturer of the block for a course id; false when the block does not bundle that course. */
    public function teachesCourse(User $user, PblBlock $block, string $courseId): bool
    {
        $blockCourse = BlockCourse::where('pbl_block_id', $block->id)->where('course_id', $courseId)->first();

        return $blockCourse !== null && $this->isCourseLecturer($user, $blockCourse);
    }

    public function isTeamMember(User $user, Team $team): bool
    {
        return $this->memo("member:{$user->id}:{$team->id}", fn () => $team->members()->where('user_id', $user->id)->exists());
    }

    public function isTeamLeader(User $user, Team $team): bool
    {
        return $this->memo("leader:{$user->id}:{$team->id}", fn () => $team->members()
            ->where('user_id', $user->id)
            ->where('role', TeamRole::Leader)
            ->exists());
    }

    public function isEnrolled(User $user, PblBlock $block): bool
    {
        return $this->memo("enrolled:{$user->id}:{$block->id}", fn () => Enrollment::where('pbl_block_id', $block->id)
            ->where('user_id', $user->id)
            ->exists());
    }

    /** Program coordinator of the block's program, or a lecturer flagged as coordinator of this block. */
    public function coordinates(User $user, PblBlock $block): bool
    {
        if ($user->hasRole('program_coordinator') && $this->sameProgram($user, $block)) {
            return true;
        }

        return $this->isBlockCoordinator($user, $block);
    }

    /** A lecturer who is this block's coordinator. */
    public function isBlockCoordinator(User $user, PblBlock $block): bool
    {
        return $user->isLecturer() && ($block->coordinator_id === $user->id || $this->memo("coordinator:{$user->id}:{$block->id}", fn () => BlockLecturer::where('pbl_block_id', $block->id)
            ->where('user_id', $user->id)
            ->where('is_coordinator', true)
            ->exists()));
    }

    public function headsProgram(User $user, PblBlock $block): bool
    {
        return $user->hasRole('kaprodi') && $this->sameProgram($user, $block);
    }

    /** Read-only oversight: kaprodi of the program, kajur of the department. */
    public function oversees(User $user, PblBlock $block): bool
    {
        return $this->headsProgram($user, $block)
            || ($user->hasRole('kajur') && $user->department_id !== null
                && $block->studyProgram?->department_id === $user->department_id);
    }

    /** Industry partners have no project link until PRD-11, so none is in scope. */
    public function partnerOf(User $user, Project $project): bool
    {
        return false;
    }

    /**
     * The lecturers of the block, its coordinator lecturer included: they review
     * team work and read logbooks and individual results (PRD-16, OVS-1 to OVS-4).
     */
    public function teaches(User $user, PblBlock $block): bool
    {
        return $this->isBlockLecturer($user, $block) || $this->isBlockCoordinator($user, $block);
    }

    /**
     * Whether the user reviews this team's work as a lecturer: its logbooks,
     * deliverables, gates and individual results. The block's coordinator
     * lecturer and a lecturer without chosen classes have every class; a team
     * without a class belongs to all of them. With a course, the assignment for
     * that course must be the one that reaches the class.
     */
    public function teachesTeam(User $user, Team $team, ?string $courseId = null): bool
    {
        $block = $team->block;

        if ($block === null || ! $user->isLecturer() || ($courseId !== null && ! $this->teachesCourse($user, $block, $courseId))) {
            return false;
        }

        if ($this->isBlockCoordinator($user, $block)) {
            return true;
        }

        return $this->assignments($user, $block)
            ->when($courseId, fn ($assignments) => $assignments->where('course_id', $courseId))
            ->contains(fn (BlockLecturer $assignment) => $team->class_group_id === null
                || $assignment->classGroups->isEmpty()
                || $assignment->classGroups->contains('id', $team->class_group_id));
    }

    /**
     * The lecturers expected to review each team's logbooks (D68): those of
     * teachesTeam(), for many teams in a fixed number of queries.
     *
     * @param  iterable<Team>  $teams
     * @return array<string, Collection<int, User>> by team id, by name
     */
    public function reviewersByTeam(iterable $teams): array
    {
        $teams = collect($teams);
        $blockIds = $teams->pluck('pbl_block_id')->unique()->values()->all();
        $assignments = BlockLecturer::with('classGroups:id')->whereIn('pbl_block_id', $blockIds)->get()->groupBy('pbl_block_id');
        $coordinators = PblBlock::whereIn('id', $blockIds)->pluck('coordinator_id', 'id');
        $users = User::role('lecturer')
            ->whereIn('id', $assignments->flatten(1)->pluck('user_id')->concat($coordinators->filter())->unique()->values())
            ->orderBy('name')->orderBy('id')
            ->get(['id', 'name', 'email']);

        return $teams->mapWithKeys(function (Team $team) use ($assignments, $coordinators, $users) {
            $ids = $assignments->get($team->pbl_block_id, collect())
                ->filter(fn (BlockLecturer $assignment) => $assignment->is_coordinator
                    || $team->class_group_id === null
                    || $assignment->classGroups->isEmpty()
                    || $assignment->classGroups->contains('id', $team->class_group_id))
                ->pluck('user_id')
                ->push($coordinators->get($team->pbl_block_id))
                ->filter()->flip();

            return [$team->id => $users->filter(fn (User $user) => $ids->has($user->id))->values()];
        })->all();
    }

    /** @return Collection<int, User> */
    public function reviewersOf(Team $team): Collection
    {
        return $this->reviewersByTeam([$team])[$team->id];
    }

    /** Gates are decided by the team's lecturers and by those who coordinate the block. */
    public function decidesGates(User $user, Team $team): bool
    {
        return $team->block !== null && ($this->coordinates($user, $team->block) || $this->teachesTeam($user, $team));
    }

    /** @return Collection<int, BlockLecturer> */
    private function assignments(User $user, PblBlock $block): Collection
    {
        return $this->memo("assignments:{$user->id}:{$block->id}", fn () => BlockLecturer::with('classGroups:id')
            ->where('pbl_block_id', $block->id)
            ->where('user_id', $user->id)
            ->get());
    }

    /** Lecturers and coordinators, the program coordinator included: those who manage team work. */
    public function manages(User $user, PblBlock $block): bool
    {
        return $this->isBlockLecturer($user, $block) || $this->coordinates($user, $block);
    }

    /** Everyone who reads the team work of the block; logbooks and individual results are narrower. */
    public function readsBlock(User $user, PblBlock $block): bool
    {
        return $user->isAdmin() || $this->manages($user, $block) || $this->oversees($user, $block);
    }

    /** Grades and scores reach students once the block is completed. */
    public function gradesReleased(PblBlock $block): bool
    {
        return $block->status === BlockStatus::Completed;
    }

    // ── List queries ────────────────────────────────────────────────────────

    /** Restricts a teams query to the teams of teachesTeam(). */
    public function reviewableTeams(Builder $query, User $user): Builder
    {
        if (! $user->isLecturer()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('block')->where(function (Builder $scope) use ($user) {
            $scope->whereHas('block', fn ($block) => $block->where('coordinator_id', $user->id))
                ->orWhereExists(fn ($assignment) => $assignment->from('block_lecturers')
                    ->whereColumn('block_lecturers.pbl_block_id', 'teams.pbl_block_id')
                    ->where('block_lecturers.user_id', $user->id)
                    ->where(fn ($reach) => $reach->where('block_lecturers.is_coordinator', true)
                        ->orWhereNull('teams.class_group_id')
                        ->orWhereNotExists(fn ($chosen) => $chosen->from('block_lecturer_class_groups')
                            ->whereColumn('block_lecturer_id', 'block_lecturers.id'))
                        ->orWhereExists(fn ($chosen) => $chosen->from('block_lecturer_class_groups')
                            ->whereColumn('block_lecturer_id', 'block_lecturers.id')
                            ->whereColumn('class_group_id', 'teams.class_group_id'))));
        });
    }

    /** Restricts a pbl_blocks query to the blocks whose team work the user reads. */
    public function readableBlocks(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $scope) use ($user) {
            $scope->whereRaw('1 = 0');
            $this->orManagedBlocks($scope, $user);

            if ($user->hasRole('kaprodi') && $user->study_program_id) {
                $scope->orWhere('pbl_blocks.study_program_id', $user->study_program_id);
            }
            if ($user->hasRole('kajur') && $user->department_id) {
                $scope->orWhereHas('studyProgram', fn ($program) => $program->where('department_id', $user->department_id));
            }
        });
    }

    /** Restricts a pbl_blocks query to the blocks of coordinates(). */
    public function coordinatedBlocks(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $scope) use ($user) {
            $scope->whereRaw('1 = 0');

            if ($user->hasRole('program_coordinator') && $user->study_program_id) {
                $scope->orWhere('pbl_blocks.study_program_id', $user->study_program_id);
            }
            if ($user->isLecturer()) {
                $scope->orWhere('pbl_blocks.coordinator_id', $user->id)
                    ->orWhereHas('blockLecturers', fn ($l) => $l->where('user_id', $user->id)->where('is_coordinator', true));
            }
        });
    }

    /** Restricts a pbl_blocks query to the blocks the user manages (lecturer or coordinator). */
    public function managedBlocks(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $scope) use ($user) {
            $scope->whereRaw('1 = 0');
            $this->orManagedBlocks($scope, $user);
        });
    }

    public function visibleBlocks(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $scope) use ($user) {
            $scope->whereIn('pbl_blocks.id', $this->readableBlockIds($user));

            if ($user->isStudent()) {
                $scope->orWhereHas('enrollments', fn ($e) => $e->where('user_id', $user->id));
            }
        });
    }

    public function visibleProjects(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $scope) use ($user) {
            $scope->whereIn('projects.pbl_block_id', $this->readableBlockIds($user));

            if ($user->isStudent()) {
                $scope->orWhere(fn (Builder $own) => $own
                    ->whereIn('projects.pbl_block_id', $this->enrolledBlockIds($user))
                    ->where(fn (Builder $project) => $project
                        ->whereIn('projects.status', self::APPROVED_PROJECT_STATUSES)
                        ->orWhere('projects.proposed_by_id', $user->id)));
            }
        });
    }

    public function visibleTeams(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $scope) use ($user) {
            $scope->whereIn('teams.pbl_block_id', $this->readableBlockIds($user));

            if ($user->isStudent()) {
                $scope->orWhereHas('members', fn ($m) => $m->where('user_id', $user->id))
                    ->orWhere(fn (Builder $forming) => $forming
                        ->whereIn('teams.pbl_block_id', $this->enrolledBlockIds($user))
                        ->where('teams.status', TeamStatus::Forming)
                        ->where('teams.join_mode', TeamJoinMode::Open));
            }
        });
    }

    /**
     * Restricts a study_programs query to those whose overview the user reads:
     * their own for program coordinator and kaprodi, their department's for
     * kajur (PRD-16, OVS-7).
     */
    public function overseenPrograms(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $scope) use ($user) {
            $scope->whereRaw('1 = 0');

            if ($user->hasAnyRole(['program_coordinator', 'kaprodi']) && $user->study_program_id) {
                $scope->orWhere('study_programs.id', $user->study_program_id);
            }
            if ($user->hasRole('kajur') && $user->department_id) {
                $scope->orWhere('study_programs.department_id', $user->department_id);
            }
        });
    }

    private function orManagedBlocks(Builder $scope, User $user): void
    {
        if ($user->isLecturer()) {
            $scope->orWhere('pbl_blocks.coordinator_id', $user->id)
                ->orWhereHas('blockLecturers', fn ($l) => $l->where('user_id', $user->id));
        }
        if ($user->hasRole('program_coordinator') && $user->study_program_id) {
            $scope->orWhere('pbl_blocks.study_program_id', $user->study_program_id);
        }
    }

    private function readableBlockIds(User $user): Builder
    {
        return $this->readableBlocks(PblBlock::query(), $user)->select('pbl_blocks.id');
    }

    private function enrolledBlockIds(User $user): Builder
    {
        return Enrollment::query()->where('user_id', $user->id)->select('pbl_block_id');
    }

    private function sameProgram(User $user, PblBlock $block): bool
    {
        return $user->study_program_id !== null && $user->study_program_id === $block->study_program_id;
    }

    /** Memoized for the duration of one routed request; console and queue code always reads fresh. */
    private function memo(string $key, Closure $resolve): mixed
    {
        $request = request();

        if (! $request->route()) {
            return $resolve();
        }

        if (! $request->attributes->has("scope:{$key}")) {
            $request->attributes->set("scope:{$key}", $resolve());
        }

        return $request->attributes->get("scope:{$key}");
    }
}
