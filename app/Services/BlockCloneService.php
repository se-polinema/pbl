<?php

namespace App\Services;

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
                'status'                => 'setup',
                'max_teams_per_project' => $source->max_teams_per_project,
            ]);

            foreach ($source->blockCourses as $bc) {
                $newBlock->blockCourses()->create([
                    'course_id'    => $bc->course_id,
                    'grade_weight' => $bc->grade_weight,
                ]);
            }

            foreach ($source->blockLecturers as $bl) {
                $newBlock->blockLecturers()->create([
                    'user_id'        => $bl->user_id,
                    'course_id'      => $bl->course_id,
                    'is_coordinator' => $bl->is_coordinator,
                ]);
            }

            $template = $source->scheduleTemplate;
            if ($template) {
                foreach ($template->milestones()->orderBy('sort_order')->get() as $tm) {
                    $dueDate = Carbon::parse($newTerm->start_date)
                        ->addDays(($tm->week_offset - 1) * 7);

                    $newBlock->milestones()->create([
                        'template_milestone_id' => $tm->id,
                        'label'                 => $tm->label,
                        'due_date'              => $dueDate->toDateString(),
                        'week_offset'           => $tm->week_offset,
                        'sort_order'            => $tm->sort_order,
                        'is_gate'               => $tm->is_gate,
                        'is_proposal'           => $tm->is_proposal,
                        'is_defense'            => $tm->is_defense,
                        'approval_required'     => $tm->is_gate,
                        'weight'                => $tm->weight,
                        'status'                => 'upcoming',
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
