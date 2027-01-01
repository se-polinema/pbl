<?php

namespace App\Services;

use App\Enums\BlockStatus;
use App\Enums\StudentStatus;
use App\Enums\TeamRole;
use App\Models\ClassGroup;
use App\Models\ClassMember;
use App\Models\Enrollment;
use App\Models\StudentTermStatus;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Class lists and the status of students, per term (PRD-17). */
class ClassRosterService
{
    /**
     * Puts the student on the list of the class, and off any other of its term.
     * Their enrollments in the unfinished blocks of that term and program follow;
     * a team belongs to one class, so a student in a team is not moved.
     */
    public function place(User $student, ClassGroup $class): ClassMember
    {
        return DB::transaction(function () use ($student, $class) {
            $enrollments = Enrollment::query()
                ->where('user_id', $student->id)
                ->where('class_group_id', '!=', $class->id)
                ->whereHas('pblBlock', fn ($block) => $block
                    ->where('academic_term_id', $class->academic_term_id)
                    ->where('study_program_id', $class->study_program_id)
                    ->where('status', '!=', BlockStatus::Completed))
                ->get();

            if ($this->inTeam($student, $enrollments->pluck('pbl_block_id')->all())) {
                throw new \DomainException('Remove the student from their team before moving them to another class.');
            }

            $enrollments->each->update(['class_group_id' => $class->id]);

            $member = ClassMember::firstOrNew(['user_id' => $student->id, 'academic_term_id' => $class->academic_term_id]);
            $from = $member->class_group_id;

            if ($from !== $class->id) {
                $member->class_group_id = $class->id;
                $member->save();

                activity()->performedOn($member)
                    ->withProperties(['user_id' => $student->id, 'from' => $from, 'to' => $class->id])
                    ->log($from === null ? 'added to class' : 'class changed');
            }

            return $member;
        });
    }

    /** Takes back an addition made by mistake; a student a block has enrolled stays. */
    public function remove(ClassGroup $class, User $student): void
    {
        if (Enrollment::where('user_id', $student->id)->where('class_group_id', $class->id)->exists()) {
            throw new \DomainException('This student is enrolled in a block with this class. Move them to another class instead.');
        }

        $member = ClassMember::where('class_group_id', $class->id)->where('user_id', $student->id)->firstOrFail();
        $member->delete();

        activity()->performedOn($class)->withProperties(['user_id' => $student->id])->log('removed from class');
    }

    /**
     * Which of the students are in a team of an unfinished block of the term.
     *
     * @param  list<string>  $userIds
     * @return array<string, true> by user id
     */
    public function inUnfinishedTeams(array $userIds, string $termId, string $programId): array
    {
        return TeamMember::whereIn('user_id', $userIds)
            ->whereHas('team.block', fn ($block) => $block
                ->where('academic_term_id', $termId)
                ->where('study_program_id', $programId)
                ->where('status', '!=', BlockStatus::Completed))
            ->pluck('user_id')
            ->mapWithKeys(fn (string $id) => [$id => true])
            ->all();
    }

    public function statusOf(User $student, string $termId): StudentStatus
    {
        return StudentTermStatus::where('user_id', $student->id)->where('academic_term_id', $termId)->first()?->status
            ?? StudentStatus::Active;
    }

    public function setStatus(User $student, string $termId, StudentStatus $status, ?User $actor, ?string $note = null): StudentTermStatus
    {
        $row = StudentTermStatus::firstOrNew(['user_id' => $student->id, 'academic_term_id' => $termId]);
        $row->fill(['status' => $status, 'note' => $note, 'set_by_id' => $actor?->id])->save();

        return $row;
    }

    /**
     * The students who may be put on the list of the class: those of its program,
     * or of none yet, who are not on it and on no list of another program.
     *
     * @return list<array{value: string, label: string}>
     */
    public function candidates(ClassGroup $class): array
    {
        $current = ClassMember::with('classGroup:id,name,study_program_id')
            ->where('academic_term_id', $class->academic_term_id)
            ->get()
            ->keyBy('user_id');

        return $this->studentsOfProgram($class->study_program_id)
            ->reject(fn (User $student) => ($member = $current->get($student->id)) !== null
                && ($member->class_group_id === $class->id || $member->classGroup->study_program_id !== $class->study_program_id))
            ->map(fn (User $student) => [
                'value' => $student->id,
                'label' => implode(', ', array_filter([
                    $student->name ?? '(no name yet)',
                    $student->nim,
                    $current->has($student->id) ? 'now in '.$current[$student->id]->classGroup->name : null,
                ])),
            ])
            ->values()
            ->all();
    }

    /** Whether the student may be put on a list of that class. */
    public function accepts(ClassGroup $class, User $student): bool
    {
        if ($student->study_program_id !== null && $student->study_program_id !== $class->study_program_id) {
            return false;
        }

        return ! ClassMember::where('user_id', $student->id)
            ->where('academic_term_id', $class->academic_term_id)
            ->whereHas('classGroup', fn ($other) => $other->where('study_program_id', '!=', $class->study_program_id))
            ->exists();
    }

    /**
     * The students of a class with their status in its term, by name.
     *
     * @return list<array{id: string, name: ?string, nim: ?string, status: string, note: ?string, teams: list<array>}>
     */
    public function students(ClassGroup $class): array
    {
        $members = ClassMember::with('user:id,name,nim')->where('class_group_id', $class->id)->get()
            ->filter(fn (ClassMember $member) => $member->user !== null);
        $statuses = StudentTermStatus::where('academic_term_id', $class->academic_term_id)
            ->whereIn('user_id', $members->pluck('user_id'))
            ->get()
            ->keyBy('user_id');
        // The teams that going on leave would take them out of.
        $teams = Team::with('members.user:id,name')
            ->whereHas('block', fn ($block) => $block
                ->where('academic_term_id', $class->academic_term_id)
                ->where('study_program_id', $class->study_program_id)
                ->where('status', '!=', BlockStatus::Completed))
            ->whereHas('members', fn ($q) => $q->whereIn('user_id', $members->pluck('user_id')))
            ->get();

        return $members->sortBy('user.name')
            ->map(fn (ClassMember $member) => [
                'id' => $member->user_id,
                'name' => $member->user->name,
                'nim' => $member->user->nim,
                'status' => ($statuses->get($member->user_id)?->status ?? StudentStatus::Active)->value,
                'note' => $statuses->get($member->user_id)?->note,
                'teams' => $teams->filter(fn (Team $team) => $team->members->contains('user_id', $member->user_id))
                    ->map(fn (Team $team) => [
                        'id' => $team->id,
                        'name' => $team->name,
                        'leads' => $team->members->firstWhere('user_id', $member->user_id)->role === TeamRole::Leader,
                        'others' => $team->members->where('user_id', '!=', $member->user_id)
                            ->map(fn (TeamMember $other) => ['value' => $other->user_id, 'label' => $other->user?->name ?? '(no name yet)'])
                            ->values()
                            ->all(),
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /** @return Collection<int, User> */
    private function studentsOfProgram(string $programId): Collection
    {
        return User::role('student')
            ->where(fn ($q) => $q->where('study_program_id', $programId)->orWhereNull('study_program_id'))
            ->orderBy('name')
            ->get(['id', 'name', 'nim']);
    }

    /** @param list<string> $blockIds */
    private function inTeam(User $student, array $blockIds): bool
    {
        return $blockIds !== [] && Team::whereIn('pbl_block_id', $blockIds)
            ->whereHas('members', fn ($q) => $q->where('user_id', $student->id))
            ->exists();
    }
}
