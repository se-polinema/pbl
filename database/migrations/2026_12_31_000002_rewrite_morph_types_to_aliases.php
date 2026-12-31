<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Class names are written as literal strings: this migration must keep working
// after the classes move to other namespaces.
return new class extends Migration
{
    private const MODELS = [
        'App\Models\AcademicTerm' => 'academic_term',
        'App\Models\Assessment' => 'assessment',
        'App\Models\BlockCourse' => 'block_course',
        'App\Models\BlockLecturer' => 'block_lecturer',
        'App\Models\ChecklistItem' => 'checklist_item',
        'App\Models\Commit' => 'commit',
        'App\Models\Consultation' => 'consultation',
        'App\Models\Contribution' => 'contribution',
        'App\Models\Course' => 'course',
        'App\Models\Cpl' => 'cpl',
        'App\Models\CplAttainment' => 'cpl_attainment',
        'App\Models\Cpmk' => 'cpmk',
        'App\Models\CpmkAttainment' => 'cpmk_attainment',
        'App\Models\Defense' => 'defense',
        'App\Models\DefenseScore' => 'defense_score',
        'App\Models\Deliverable' => 'deliverable',
        'App\Models\DeliverableTemplate' => 'deliverable_template',
        'App\Models\DeliverableVersion' => 'deliverable_version',
        'App\Models\Department' => 'department',
        'App\Models\Enrollment' => 'enrollment',
        'App\Models\ExpoFeedback' => 'expo_feedback',
        'App\Models\GitIdentity' => 'git_identity',
        'App\Models\Logbook' => 'logbook',
        'App\Models\LogbookEvidence' => 'logbook_evidence',
        'App\Models\Milestone' => 'milestone',
        'App\Models\MilestoneFeedback' => 'milestone_feedback',
        'App\Models\MilestoneGate' => 'milestone_gate',
        'App\Models\ObeReport' => 'obe_report',
        'App\Models\OriginalityCheck' => 'originality_check',
        'App\Models\PblBlock' => 'pbl_block',
        'App\Models\PeerAssessment' => 'peer_assessment',
        'App\Models\Project' => 'project',
        'App\Models\ProjectClap' => 'project_clap',
        'App\Models\ProjectComment' => 'project_comment',
        'App\Models\ProjectCourse' => 'project_course',
        'App\Models\ProjectFollow' => 'project_follow',
        'App\Models\ProjectProposal' => 'project_proposal',
        'App\Models\ProjectShowcase' => 'project_showcase',
        'App\Models\Reflection' => 'reflection',
        'App\Models\Repository' => 'repository',
        'App\Models\RevisionRequest' => 'revision_request',
        'App\Models\Rubric' => 'rubric',
        'App\Models\ScheduleTemplate' => 'schedule_template',
        'App\Models\SelfAssessment' => 'self_assessment',
        'App\Models\Setting' => 'setting',
        'App\Models\StudyProgram' => 'study_program',
        'App\Models\Task' => 'task',
        'App\Models\TeachingEvaluation' => 'teaching_evaluation',
        'App\Models\Team' => 'team',
        'App\Models\TeamChecklistCompletion' => 'team_checklist_completion',
        'App\Models\TeamMember' => 'team_member',
        'App\Models\TemplateMilestone' => 'template_milestone',
        'App\Models\User' => 'user',
    ];

    private const NOTIFICATIONS = [
        'App\Notifications\ConsultationScheduled' => 'consultation_scheduled',
        'App\Notifications\LogbookVerified' => 'logbook_verified',
    ];

    private const MODEL_COLUMNS = [
        ['activity_log', 'subject_type'],
        ['activity_log', 'causer_type'],
        ['media', 'model_type'],
        ['model_has_roles', 'model_type'],
        ['model_has_permissions', 'model_type'],
        ['notifications', 'notifiable_type'],
    ];

    public function up(): void
    {
        $this->rewrite(self::MODELS, self::NOTIFICATIONS);
    }

    public function down(): void
    {
        $this->rewrite(array_flip(self::MODELS), array_flip(self::NOTIFICATIONS));
    }

    private function rewrite(array $models, array $notifications): void
    {
        DB::transaction(function () use ($models, $notifications) {
            foreach (self::MODEL_COLUMNS as [$table, $column]) {
                foreach ($models as $from => $to) {
                    DB::table($table)->where($column, $from)->update([$column => $to]);
                }
            }

            foreach ($notifications as $from => $to) {
                DB::table('notifications')->where('type', $from)->update(['type' => $to]);
            }
        });
    }
};
