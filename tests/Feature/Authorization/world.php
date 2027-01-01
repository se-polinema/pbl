<?php

/*
 * Shared fixtures for the authorization tests: two study programs, two blocks
 * and one actor for every role and scope the PRD-02 matrix distinguishes.
 *
 * Block A belongs to program P1 (department D1); block B to program P2 (D2).
 * Team T (student as leader, mate as member) and team U (otherStudent) are in A.
 */

use App\Enums\BlockStatus;
use App\Enums\DeliverableStatus;
use App\Enums\LogbookStatus;
use App\Enums\TeamRole;
use App\Enums\TeamStatus;
use App\Models;
use Database\Seeders\ReferenceSeeder;

const ACTORS = [
    'admin', 'kajur', 'otherKajur', 'kaprodi', 'otherKaprodi', 'coordinator', 'otherCoordinator',
    'blockCoordinator', 'lecturer', 'lecturer2', 'outsideLecturer',
    'student', 'mate', 'otherStudent', 'outsider', 'roleless',
];

function authWorld(): object
{
    (new ReferenceSeeder)->run();

    $w = new stdClass;

    $w->departmentA = Models\Department::factory()->create();
    $w->departmentB = Models\Department::factory()->create();
    $w->programA = Models\StudyProgram::factory()->create(['department_id' => $w->departmentA->id]);
    $w->programB = Models\StudyProgram::factory()->create(['department_id' => $w->departmentB->id]);
    $w->term = Models\AcademicTerm::factory()->create(['is_active' => true]);
    $w->template = Models\ScheduleTemplate::factory()->create();

    $block = fn ($program) => Models\PblBlock::factory()->create([
        'study_program_id' => $program->id,
        'academic_term_id' => $w->term->id,
        'schedule_template_id' => $w->template->id,
        'status' => BlockStatus::Active,
    ]);
    $w->block = $block($w->programA);
    $w->blockB = $block($w->programB);

    $w->course = Models\Course::factory()->create(['study_program_id' => $w->programA->id]);
    $w->course2 = Models\Course::factory()->create(['study_program_id' => $w->programA->id]);
    foreach ([$w->course, $w->course2] as $course) {
        $w->block->blockCourses()->create(['course_id' => $course->id, 'grade_weight' => 100]);
    }
    $w->blockB->blockCourses()->create(['course_id' => $w->course->id, 'grade_weight' => 100]);

    $roles = [
        'admin' => 'admin', 'kajur' => 'kajur', 'otherKajur' => 'kajur', 'kaprodi' => 'kaprodi',
        'otherKaprodi' => 'kaprodi', 'coordinator' => 'program_coordinator',
        'otherCoordinator' => 'program_coordinator', 'blockCoordinator' => 'lecturer',
        'lecturer' => 'lecturer', 'lecturer2' => 'lecturer', 'outsideLecturer' => 'lecturer',
        'student' => 'student', 'mate' => 'student', 'otherStudent' => 'student',
        'outsider' => 'student', 'freeStudent' => 'student', 'roleless' => null,
    ];
    $scopes = [
        'kajur' => ['department_id' => $w->departmentA->id],
        'otherKajur' => ['department_id' => $w->departmentB->id],
        'kaprodi' => ['study_program_id' => $w->programA->id],
        'otherKaprodi' => ['study_program_id' => $w->programB->id],
        'coordinator' => ['study_program_id' => $w->programA->id],
        'otherCoordinator' => ['study_program_id' => $w->programB->id],
    ];
    foreach ($roles as $key => $role) {
        $user = Models\User::factory()->create(['name' => $key]);
        $user->forceFill($scopes[$key] ?? [])->save();
        if ($role) {
            $user->assignRole($role);
        }
        $w->{$key} = $user;
    }

    $teach = fn ($block, $user, $course, $coordinator = false) => $block->blockLecturers()->create([
        'user_id' => $user->id, 'course_id' => $course->id, 'is_coordinator' => $coordinator,
    ]);
    $teach($w->block, $w->lecturer, $w->course);
    $teach($w->block, $w->lecturer2, $w->course2);
    $teach($w->block, $w->blockCoordinator, $w->course2, true);
    $teach($w->blockB, $w->outsideLecturer, $w->course);

    $class = fn ($block, $name) => Models\ClassGroup::factory()->create([
        'study_program_id' => $block->study_program_id, 'academic_term_id' => $block->academic_term_id, 'name' => $name,
    ]);
    $w->classGroup = $class($w->block, '3A');
    $w->classGroupB = $class($w->blockB, '3B');
    $w->emptyClassGroup = $class($w->block, '3Z');

    foreach (['student', 'mate', 'otherStudent', 'freeStudent'] as $key) {
        Models\Enrollment::create(['pbl_block_id' => $w->block->id, 'user_id' => $w->{$key}->id, 'class_group_id' => $w->classGroup->id, 'enrolled_at' => now()]);
    }
    Models\Enrollment::create(['pbl_block_id' => $w->blockB->id, 'user_id' => $w->outsider->id, 'class_group_id' => $w->classGroupB->id, 'enrolled_at' => now()]);

    $w->milestone = Models\Milestone::factory()->create(['pbl_block_id' => $w->block->id, 'is_gate' => true, 'status' => 'open']);
    $w->defenseMilestone = Models\Milestone::factory()->create(['pbl_block_id' => $w->block->id, 'is_defense' => true, 'sort_order' => 2]);
    $w->foreignMilestone = Models\Milestone::factory()->create(['pbl_block_id' => $w->blockB->id, 'is_defense' => true]);

    $w->project = Models\Project::factory()->create(['pbl_block_id' => $w->block->id, 'status' => 'approved']);
    $w->ownProposal = Models\Project::factory()->create([
        'pbl_block_id' => $w->block->id, 'status' => 'proposed',
        'proposed_by_id' => $w->student->id, 'proposed_by_role' => 'student',
    ]);
    $w->proposal = Models\ProjectProposal::factory()->create([
        'project_id' => $w->ownProposal->id, 'proposer_id' => $w->student->id, 'status' => 'submitted',
    ]);

    $team = fn ($block, $members, $attributes = []) => tap(
        Models\Team::factory()->create($attributes + ['pbl_block_id' => $block->id, 'status' => TeamStatus::Forming]),
        function ($team) use ($members) {
            foreach ($members as $i => $user) {
                Models\TeamMember::create([
                    'team_id' => $team->id, 'user_id' => $user->id,
                    'role' => $i === 0 ? TeamRole::Leader : TeamRole::Member, 'joined_at' => now()->addSeconds($i),
                ]);
            }
        },
    );
    $w->team = $team($w->block, [$w->student, $w->mate], ['project_id' => $w->project->id, 'name' => 'Team T']);
    $w->otherTeam = $team($w->block, [$w->otherStudent], ['name' => 'Team U']);
    $w->teamB = $team($w->blockB, [$w->outsider], ['name' => 'Team V']);

    $w->task = Models\Task::factory()->create(['team_id' => $w->team->id, 'milestone_id' => $w->milestone->id]);
    $w->gate = Models\MilestoneGate::factory()->create(['team_id' => $w->team->id, 'milestone_id' => $w->milestone->id]);
    $w->feedback = Models\MilestoneFeedback::factory()->create([
        'team_id' => $w->team->id, 'milestone_id' => $w->milestone->id, 'given_by_id' => $w->lecturer->id,
    ]);
    $template = Models\DeliverableTemplate::factory()->create(['milestone_id' => $w->milestone->id]);
    $w->checklistItem = Models\ChecklistItem::factory()->create(['deliverable_template_id' => $template->id]);

    $w->deliverable = Models\Deliverable::factory()->create([
        'team_id' => $w->team->id, 'milestone_id' => $w->milestone->id, 'status' => DeliverableStatus::Submitted,
    ]);
    // Weeks of the block, one logbook per week (LOG-1).
    $w->week = fn (int $number) => App\Support\BlockCalendar::monday($w->term->start_date)->addWeeks($number - 1)->toDateString();
    $logbook = fn (int $number, LogbookStatus $status, array $attributes = []) => Models\Logbook::factory()->create($attributes + [
        'team_id' => $w->team->id, 'user_id' => $w->student->id,
        'milestone_id' => $w->milestone->id, 'status' => $status, 'week_start' => ($w->week)($number),
        'submitted_at' => $status === LogbookStatus::Draft ? null : now(),
    ]);
    $w->draftLogbook = $logbook(2, LogbookStatus::Draft);
    $w->activity = $w->draftLogbook->activities()->create(['activity_date' => ($w->week)(2), 'description' => 'SecretActivityText', 'hours' => 2]);
    $w->evidence = $w->activity->evidences()->create(['logbook_id' => $w->draftLogbook->id, 'type' => 'url', 'ref' => 'https://example.test']);
    $w->mark = $w->draftLogbook->marks()->create([
        'mark_date' => Carbon\CarbonImmutable::parse(($w->week)(2))->addDay(), 'reason' => 'sick',
    ]);
    $w->submittedLogbook = $logbook(3, LogbookStatus::Submitted);
    $w->submittedActivity = $w->submittedLogbook->activities()->create(['activity_date' => ($w->week)(3), 'description' => 'SecretActivityText', 'hours' => 3]);
    $w->review = $w->submittedLogbook->reviews()->create(['reviewer_id' => $w->lecturer->id, 'version' => 1, 'comment' => 'SecretReviewText']);
    // Resubmitted after a request, which its author has not closed.
    $w->revisedLogbook = $logbook(4, LogbookStatus::Submitted, ['version' => 2]);
    $w->request = $w->revisedLogbook->reviews()->create([
        'reviewer_id' => $w->lecturer->id, 'version' => 1, 'decision' => 'request_revision', 'comment' => 'SecretReviewText',
    ]);

    $w->consultation = Models\Consultation::factory()->create([
        'team_id' => $w->team->id, 'milestone_id' => $w->milestone->id,
        'lecturer_id' => $w->lecturer->id, 'requested_by_id' => $w->lecturer->id,
    ]);
    $w->rubric = Models\Rubric::factory()->create(['pbl_block_id' => $w->block->id, 'course_id' => $w->course->id]);
    $w->rubricB = Models\Rubric::factory()->create(['pbl_block_id' => $w->blockB->id, 'course_id' => $w->course->id]);
    $w->defense = Models\Defense::factory()->create([
        'team_id' => $w->team->id, 'milestone_id' => $w->defenseMilestone->id,
        'panel_user_ids' => [$w->lecturer2->id, $w->outsideLecturer->id],
    ]);
    $w->check = Models\OriginalityCheck::factory()->create(['team_id' => $w->team->id]);
    $w->obeReport = Models\ObeReport::factory()->create(['pbl_block_id' => $w->block->id, 'generated_by_id' => $w->kaprodi->id]);
    $w->comment = Models\ProjectComment::factory()->create(['project_id' => $w->project->id]);

    return $w;
}

/** Sends the request as the actor and undoes whatever it wrote, so the next actor sees the same data. */
function requestAs($test, ?Models\User $user, string $method, string $url, array $data = [])
{
    Illuminate\Support\Facades\DB::beginTransaction();

    try {
        app()->forgetScopedInstances();

        return $test->actingAs($user)->call($method, $url, $data);
    } finally {
        Illuminate\Support\Facades\DB::rollBack();
    }
}
