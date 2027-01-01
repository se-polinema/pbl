<?php

namespace App\Services;

use App\Enums\BlockStatus;
use App\Enums\StudentStatus;
use App\Models\AcademicTerm;
use App\Models\ClassGroup;
use App\Models\Enrollment;
use App\Models\PblBlock;
use App\Models\StudentTermStatus;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PblBlockService
{
    public function __construct(private readonly ClassRosterService $roster) {}

    public function createWithTimeline(array $data): PblBlock
    {
        return DB::transaction(function () use ($data) {
            $block = PblBlock::create([
                'study_program_id'    => $data['study_program_id'],
                'academic_term_id'    => $data['academic_term_id'],
                'schedule_template_id' => $data['schedule_template_id'],
                'coordinator_id'      => $data['coordinator_id'] ?? null,
                'name'                => $data['name'],
                'description'         => $data['description'] ?? null,
                'status'              => BlockStatus::Setup,
                'max_teams_per_project' => $data['max_teams_per_project'] ?? 3,
            ]);

            // Attach bundled courses
            foreach ($data['course_ids'] ?? [] as $courseId) {
                $block->blockCourses()->create([
                    'course_id'    => $courseId,
                    'grade_weight' => $data['course_weights'][$courseId] ?? 100.00,
                ]);
            }

            // Attach lecturers per subject
            foreach ($data['lecturer_assignments'] ?? [] as $assignment) {
                $block->blockLecturers()->create([
                    'user_id'        => $assignment['user_id'],
                    'course_id'      => $assignment['course_id'],
                    'is_coordinator' => $assignment['is_coordinator'] ?? false,
                ]);
            }

            $this->generateMilestones($block);

            return $block->load('milestones');
        });
    }

    public function generateMilestones(PblBlock $block): void
    {
        $term = AcademicTerm::findOrFail($block->academic_term_id);
        $startDate = Carbon::parse($term->start_date);

        $templateMilestones = $block->scheduleTemplate->milestones()->orderBy('sort_order')->get();

        foreach ($templateMilestones as $templateMilestone) {
            // week_offset 1 = start date itself; offset 4 = start + 3 weeks
            $dueDate = $startDate->copy()->addDays(($templateMilestone->week_offset - 1) * 7);

            $block->milestones()->create([
                'template_milestone_id' => $templateMilestone->id,
                'label'                 => $templateMilestone->label,
                'due_date'              => $dueDate->toDateString(),
                'week_offset'           => $templateMilestone->week_offset,
                'sort_order'            => $templateMilestone->sort_order,
                'is_gate'               => $templateMilestone->is_gate,
                'is_proposal'           => $templateMilestone->is_proposal,
                'is_defense'            => $templateMilestone->is_defense,
                'weight'                => $templateMilestone->weight,
                'approval_required'     => $templateMilestone->is_gate,
            ]);
        }
    }

    /** The class of that name for the block's program and term, created when missing (CLS-5). */
    public function classNamed(PblBlock $block, string $name): ClassGroup
    {
        return ClassGroup::createOrFirst([
            'study_program_id' => $block->study_program_id,
            'academic_term_id' => $block->academic_term_id,
            'name'             => ClassGroup::normalizeName($name),
        ]);
    }

    /**
     * Students who can be added to the block by hand: those of its study
     * program, or of none yet, who are not already enrolled.
     *
     * @return \Illuminate\Support\Collection<int, array{id: string, name: ?string, nim: ?string}>
     */
    public function enrollCandidates(PblBlock $block): \Illuminate\Support\Collection
    {
        return User::role('student')
            ->where(fn ($q) => $q->where('study_program_id', $block->study_program_id)->orWhereNull('study_program_id'))
            ->whereNotIn('id', Enrollment::where('pbl_block_id', $block->id)->select('user_id'))
            // Nor those on leave or gone in the block's term.
            ->whereNotIn('id', StudentTermStatus::where('academic_term_id', $block->academic_term_id)
                ->where('status', '!=', StudentStatus::Active)
                ->select('user_id'))
            ->orderBy('name')
            ->get(['id', 'name', 'nim'])
            ->map(fn ($user) => $user->only(['id', 'name', 'nim']))
            ->values();
    }

    /**
     * Moves an enrolled student to another class of the block. A team belongs
     * to one class, so a student who is in a team of this block must leave it
     * first.
     */
    public function moveToClass(Enrollment $enrollment, ClassGroup $classGroup): void
    {
        if (! $classGroup->fits($enrollment->pblBlock)) {
            throw new \DomainException('Kelas tidak sesuai dengan program studi dan semester blok ini.');
        }

        if ($enrollment->class_group_id === $classGroup->id) {
            return;
        }

        $inTeam = \App\Models\Team::where('pbl_block_id', $enrollment->pbl_block_id)
            ->whereHas('members', fn ($q) => $q->where('user_id', $enrollment->user_id))
            ->exists();

        if ($inTeam) {
            throw new \DomainException('Keluarkan mahasiswa dari tim sebelum memindahkan kelas.');
        }

        $from = $enrollment->classGroup->name;

        DB::transaction(function () use ($enrollment, $classGroup) {
            $enrollment->update(['class_group_id' => $classGroup->id]);
            // The class list of the term, and the other blocks of the term, follow.
            $this->roster->place($enrollment->user, $classGroup);
        });

        activity()->performedOn($enrollment)
            ->withProperties(['from' => $from, 'to' => $classGroup->name])
            ->log('enrollment class changed');
    }

    /**
     * Enrolls the students in that class and puts them on its list. Who is
     * already enrolled keeps their class; who is not active in the term, or is
     * in a team of another block with another class, is left out.
     *
     * @return list<array{name: string, reason: string}> those left out
     */
    public function enrollStudents(PblBlock $block, array $studentIds, ClassGroup $classGroup): array
    {
        if (! $classGroup->fits($block)) {
            throw new \DomainException('Kelas tidak sesuai dengan program studi dan semester blok ini.');
        }

        return DB::transaction(function () use ($block, $studentIds, $classGroup) {
            $left = [];

            foreach (User::whereKey($studentIds)->get() as $student) {
                $enrollment = Enrollment::withTrashed()->firstOrNew(['pbl_block_id' => $block->id, 'user_id' => $student->id]);

                if ($enrollment->exists && ! $enrollment->trashed()) {
                    continue;
                }

                try {
                    $status = $this->roster->statusOf($student, $block->academic_term_id);

                    if ($status !== StudentStatus::Active) {
                        throw new \DomainException($status->label().' in this term.');
                    }

                    $this->roster->place($student, $classGroup);
                } catch (\DomainException $e) {
                    $left[] = ['name' => $student->name ?? $student->nim ?? $student->id, 'reason' => $e->getMessage()];

                    continue;
                }

                $enrollment->fill(['class_group_id' => $classGroup->id, 'enrolled_at' => now()]);
                $enrollment->deleted_at = null;
                $enrollment->save();
            }

            return $left;
        });
    }

    /**
     * Enrolls everyone on the list of the class who is not enrolled yet.
     *
     * @return array{enrolled: int, left: list<array{name: string, reason: string}>}
     */
    public function enrollClass(PblBlock $block, ClassGroup $classGroup): array
    {
        $waiting = $classGroup->members()
            ->whereNotIn('user_id', Enrollment::where('pbl_block_id', $block->id)->select('user_id'))
            ->pluck('user_id')
            ->all();
        $left = $this->enrollStudents($block, $waiting, $classGroup);

        return ['enrolled' => count($waiting) - count($left), 'left' => $left];
    }
}
