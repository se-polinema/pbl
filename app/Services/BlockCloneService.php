<?php

namespace App\Services;

use App\Enums\BlockStatus;
use App\Enums\MilestoneStatus;
use App\Models\AcademicTerm;
use App\Models\PblBlock;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BlockCloneService
{
    public function clone(PblBlock $source, AcademicTerm $newTerm, ?string $newName = null): PblBlock
    {
        if ($source->academic_term_id === $newTerm->id) {
            throw new \DomainException('Cannot clone into the same academic term.');
        }

        return DB::transaction(function () use ($source, $newTerm, $newName) {
            $newBlock = PblBlock::create([
                'study_program_id'      => $source->study_program_id,
                'academic_term_id'      => $newTerm->id,
                'schedule_template_id'  => $source->schedule_template_id,
                'coordinator_id'        => $source->coordinator_id,
                'name'                  => $newName ?? $source->name . ' (Clone)',
                'status'                => BlockStatus::Setup,
                'max_teams_per_project' => $source->max_teams_per_project,
                // The calendar exceptions are dates of one term and are not copied.
                'logbook_settings'      => $source->logbook_settings,
            ]);

            foreach ($source->blockCourses as $blockCourse) {
                $newBlock->blockCourses()->create([
                    'course_id'    => $blockCourse->course_id,
                    'grade_weight' => $blockCourse->grade_weight,
                ]);
            }

            foreach ($source->blockLecturers as $blockLecturer) {
                $newBlock->blockLecturers()->create([
                    'user_id'        => $blockLecturer->user_id,
                    'course_id'      => $blockLecturer->course_id,
                    'is_coordinator' => $blockLecturer->is_coordinator,
                ]);
            }

            $template = $source->scheduleTemplate;
            if ($template) {
                foreach ($template->milestones()->orderBy('sort_order')->get() as $templateMilestone) {
                    $dueDate = Carbon::parse($newTerm->start_date)
                        ->addDays(($templateMilestone->week_offset - 1) * 7);

                    $newBlock->milestones()->create([
                        'template_milestone_id' => $templateMilestone->id,
                        'label'                 => $templateMilestone->label,
                        'due_date'              => $dueDate->toDateString(),
                        'week_offset'           => $templateMilestone->week_offset,
                        'sort_order'            => $templateMilestone->sort_order,
                        'is_gate'               => $templateMilestone->is_gate,
                        'is_proposal'           => $templateMilestone->is_proposal,
                        'is_defense'            => $templateMilestone->is_defense,
                        'approval_required'     => $templateMilestone->is_gate,
                        'weight'                => $templateMilestone->weight,
                        'status'                => MilestoneStatus::Upcoming,
                    ]);
                }
            }

            foreach ($source->rubrics as $rubric) {
                $newBlock->rubrics()->create([
                    'course_id'  => $rubric->course_id,
                    'name'       => $rubric->name,
                    'definition' => $rubric->definition,
                    'is_active'  => $rubric->is_active,
                ]);
            }

            return $newBlock;
        });
    }
}
