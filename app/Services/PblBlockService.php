<?php

namespace App\Services;

use App\Enums\BlockStatus;
use App\Models\AcademicTerm;
use App\Models\Enrollment;
use App\Models\PblBlock;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PblBlockService
{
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

    public function enrollStudents(PblBlock $block, array $studentIds, ?string $className = null): void
    {
        foreach ($studentIds as $studentId) {
            Enrollment::firstOrCreate(
                ['pbl_block_id' => $block->id, 'user_id' => $studentId],
                ['class_name' => $className, 'enrolled_at' => now()]
            );
        }
    }
}
