<?php

namespace App\Support;

/**
 * Stable aliases stored in polymorphic columns. An alias must never change once
 * data uses it; only the class it points to may move.
 */
final class MorphMap
{
    public const ALIASES = [
        'academic_term'             => \App\Models\AcademicTerm::class,
        'assessment'                => \App\Models\Assessment::class,
        'block_course'              => \App\Models\BlockCourse::class,
        'block_lecturer'            => \App\Models\BlockLecturer::class,
        'checklist_item'            => \App\Models\ChecklistItem::class,
        'class_group'               => \App\Models\ClassGroup::class,
        'class_member'              => \App\Models\ClassMember::class,
        'commit'                    => \App\Models\Commit::class,
        'consultation'              => \App\Models\Consultation::class,
        'contribution'              => \App\Models\Contribution::class,
        'course'                    => \App\Models\Course::class,
        'cpl'                       => \App\Models\Cpl::class,
        'cpl_attainment'            => \App\Models\CplAttainment::class,
        'cpmk'                      => \App\Models\Cpmk::class,
        'cpmk_attainment'           => \App\Models\CpmkAttainment::class,
        'defense'                   => \App\Models\Defense::class,
        'defense_score'             => \App\Models\DefenseScore::class,
        'deliverable'               => \App\Models\Deliverable::class,
        'deliverable_template'      => \App\Models\DeliverableTemplate::class,
        'deliverable_version'       => \App\Models\DeliverableVersion::class,
        'department'                => \App\Models\Department::class,
        'enrollment'                => \App\Models\Enrollment::class,
        'expo_feedback'             => \App\Models\ExpoFeedback::class,
        'git_identity'              => \App\Models\GitIdentity::class,
        'logbook'                   => \App\Models\Logbook::class,
        'logbook_evidence'          => \App\Models\LogbookEvidence::class,
        'milestone'                 => \App\Models\Milestone::class,
        'milestone_feedback'        => \App\Models\MilestoneFeedback::class,
        'milestone_gate'            => \App\Models\MilestoneGate::class,
        'obe_report'                => \App\Models\ObeReport::class,
        'originality_check'         => \App\Models\OriginalityCheck::class,
        'pbl_block'                 => \App\Models\PblBlock::class,
        'peer_assessment'           => \App\Models\PeerAssessment::class,
        'project'                   => \App\Models\Project::class,
        'project_clap'              => \App\Models\ProjectClap::class,
        'project_comment'           => \App\Models\ProjectComment::class,
        'project_course'            => \App\Models\ProjectCourse::class,
        'project_follow'            => \App\Models\ProjectFollow::class,
        'project_proposal'          => \App\Models\ProjectProposal::class,
        'project_showcase'          => \App\Models\ProjectShowcase::class,
        'reflection'                => \App\Models\Reflection::class,
        'repository'                => \App\Models\Repository::class,
        'revision_request'          => \App\Models\RevisionRequest::class,
        'rubric'                    => \App\Models\Rubric::class,
        'schedule_template'         => \App\Models\ScheduleTemplate::class,
        'self_assessment'           => \App\Models\SelfAssessment::class,
        'setting'                   => \App\Models\Setting::class,
        'student_term_status'       => \App\Models\StudentTermStatus::class,
        'study_program'             => \App\Models\StudyProgram::class,
        'task'                      => \App\Models\Task::class,
        'teaching_evaluation'       => \App\Models\TeachingEvaluation::class,
        'team'                      => \App\Models\Team::class,
        'team_checklist_completion' => \App\Models\TeamChecklistCompletion::class,
        'team_member'               => \App\Models\TeamMember::class,
        'template_milestone'        => \App\Models\TemplateMilestone::class,
        'user'                      => \App\Models\User::class,
    ];
}
