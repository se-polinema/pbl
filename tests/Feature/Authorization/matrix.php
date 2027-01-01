<?php

use App\Enums\BlockStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Keys are "route.name" or "route.name#variant".
 *
 * @return array<string, array{method: string, url: Closure, allow: list<string>, data?: Closure, before?: Closure}>
 */
function authorizationMatrix(): array
{
    // Groups of actors, named after the matrix scopes.
    $bl = ['blockCoordinator', 'lecturer', 'lecturer2'];
    $coord = ['coordinator', 'blockCoordinator'];
    $reviewers = ['coordinator', ...$bl];
    $reads = ['admin', 'kajur', 'kaprodi', ...$reviewers];
    // PRD-16: individual results and grades before release are for those who teach, and admin.
    $results = ['admin', ...$bl];
    $team = ['student', 'mate'];
    $enrolled = ['student', 'mate', 'otherStudent'];
    $roled = array_values(array_diff(ACTORS, ['roleless']));
    $blockSetup = ['admin', 'kaprodi', ...$coord];
    // Creating and configuring blocks is the coordinator's work, not the kaprodi's.
    $configures = ['admin', ...$coord];
    $managers = ['admin', ...$reviewers];

    $row = fn (string $method, Closure $url, array $allow, ?Closure $data = null, ?Closure $before = null) => array_filter(
        compact('method', 'url', 'allow', 'data', 'before'),
        fn ($value) => $value !== null,
    );
    $get = fn (Closure $url, array $allow, ?Closure $before = null) => $row('GET', $url, $allow, null, $before);
    $post = fn (Closure $url, array $allow, ?Closure $data = null, ?Closure $before = null) => $row('POST', $url, $allow, $data, $before);
    $released = fn ($w) => $w->block->update(['status' => BlockStatus::Completed]);

    $blockData = fn ($w) => [
        'study_program_id' => $w->programA->id, 'academic_term_id' => $w->term->id,
        'schedule_template_id' => $w->template->id, 'name' => 'New block', 'course_ids' => [$w->course->id],
    ];
    $projectData = fn ($w) => [
        'pbl_block_id' => $w->block->id, 'title' => 'Idea', 'type' => 'internal',
        'sharing_mode' => 'exclusive', 'max_team_size' => 5,
    ];
    $score = fn () => ['scores' => ['presentation' => 3, 'q_and_a' => 3, 'innovation' => 3, 'impact' => 3]];
    $peer = ['contribution' => 3, 'communication' => 3, 'quality' => 3];
    $peerUrl = fn (string $route) => fn ($w) => route($route, [$w->team, $w->milestone]);
    $defenseUrl = fn (string $route) => fn ($w) => route($route, [$w->team, $w->defenseMilestone]);

    return [
        // Block
        'blocks.index' => $get(fn () => route('blocks.index'), $roled),
        'blocks.create' => $get(fn () => route('blocks.create'), ['admin', 'coordinator', 'otherCoordinator']),
        'blocks.store' => $post(fn () => route('blocks.store'), ['admin', 'coordinator'], $blockData),
        'blocks.show' => $get(fn ($w) => route('blocks.show', $w->block), [...$reads, ...$enrolled]),
        'blocks.enroll' => $post(fn ($w) => route('blocks.enroll', $w->block), $configures, fn ($w) => ['student_ids' => [$w->outsider->id], 'class_group_id' => $w->classGroup->id]),
        'blocks.enroll-class' => $post(fn ($w) => route('blocks.enroll-class', $w->block), $configures, fn ($w) => ['class_group_id' => $w->classGroup->id]),
        'blocks.enrollments.class' => $row('PATCH', fn ($w) => route('blocks.enrollments.class', [$w->block, $w->block->enrollments()->firstOrFail()]), $configures, fn ($w) => ['class_group_id' => $w->classGroup->id]),
        'students.import' => $get(fn ($w) => route('students.import', $w->block), $configures),
        'students.import.post' => $post(fn ($w) => route('students.import.post', $w->block), $configures, fn () => [
            'file' => UploadedFile::fake()->createWithContent('students.csv', "nim,name\n999,Someone\n"),
        ]),
        'blocks.clone' => $post(fn ($w) => route('blocks.clone', $w->block), $configures, fn () => [
            'academic_term_id' => App\Models\AcademicTerm::factory()->create()->id,
        ]),

        'blocks.lecturers.classes' => $row('PUT', fn ($w) => route('blocks.lecturers.classes', [$w->block, $w->block->blockLecturers()->firstOrFail()]), $configures, fn () => ['class_group_ids' => []]),

        'approvals.index' => $get(fn () => route('approvals.index'), ['coordinator', 'otherCoordinator', 'blockCoordinator']),
        'review.index' => $get(fn () => route('review.index'), [...$bl, 'outsideLecturer']),

        // Class
        'classes.index' => $get(fn () => route('classes.index'), ['admin', 'coordinator', 'otherCoordinator']),
        'classes.store' => $post(fn () => route('classes.store'), ['admin', 'coordinator'], fn ($w) => [
            'study_program_id' => $w->programA->id, 'academic_term_id' => $w->term->id, 'name' => '3C',
        ]),
        'classes.update' => $row('PATCH', fn ($w) => route('classes.update', $w->classGroup), ['admin', 'coordinator'], fn () => ['name' => '3D']),
        'classes.destroy' => $row('DELETE', fn ($w) => route('classes.destroy', $w->emptyClassGroup), ['admin', 'coordinator']),
        'classes.rollup' => $get(fn () => route('classes.rollup'), ['coordinator', 'otherCoordinator']),
        'classes.rollup.store' => $post(fn () => route('classes.rollup.store'), ['coordinator', 'otherCoordinator']),
        'classes.upload' => $get(fn () => route('classes.upload'), ['coordinator', 'otherCoordinator']),
        'classes.upload.preview' => $post(fn () => route('classes.upload.preview'), ['coordinator', 'otherCoordinator']),
        'classes.upload.store' => $post(fn () => route('classes.upload.store'), ['coordinator', 'otherCoordinator']),
        'classes.show' => $get(fn ($w) => route('classes.show', $w->classGroup), ['admin', 'coordinator']),
        'classes.students.store' => $post(fn ($w) => route('classes.students.store', $w->classGroup), ['coordinator'], fn ($w) => ['user_id' => $w->freeStudent->id]),
        'classes.students.destroy' => $row('DELETE', fn ($w) => route('classes.students.destroy', [$w->emptyClassGroup, $w->outsider]), ['coordinator'], null, fn ($w) => App\Models\ClassMember::create([
            'user_id' => $w->outsider->id, 'class_group_id' => $w->emptyClassGroup->id, 'academic_term_id' => $w->term->id,
        ])),
        'classes.students.status' => $row('PUT', fn ($w) => route('classes.students.status', [$w->emptyClassGroup, $w->outsider]), ['coordinator'], fn () => ['status' => 'on_leave'], fn ($w) => App\Models\ClassMember::create([
            'user_id' => $w->outsider->id, 'class_group_id' => $w->emptyClassGroup->id, 'academic_term_id' => $w->term->id,
        ])),

        // Project
        'projects.index' => $get(fn () => route('projects.index'), $roled),
        'projects.show' => $get(fn ($w) => route('projects.show', $w->project), [...$reads, ...$enrolled]),
        'projects.show#unapproved' => $get(fn ($w) => route('projects.show', $w->ownProposal), [...$reads, 'student']),
        'projects.create' => $get(fn ($w) => route('projects.create', ['block_id' => $w->block->id]), ['admin', ...$reviewers, ...$enrolled]),
        'projects.store' => $post(fn () => route('projects.store'), ['admin', ...$reviewers, ...$enrolled], $projectData),
        'projects.revise' => $get(fn ($w) => route('projects.revise', $w->ownProposal), ['student'], fn ($w) => $w->proposal->update(['status' => 'revision_requested'])),
        'projects.resubmit' => $row('PUT', fn ($w) => route('projects.resubmit', $w->ownProposal), ['student'], $projectData, fn ($w) => $w->proposal->update(['status' => 'revision_requested'])),
        'proposals.approve' => $post(fn ($w) => route('proposals.approve', $w->proposal), $coord),
        'proposals.reject' => $post(fn ($w) => route('proposals.reject', $w->proposal), $coord),
        'proposals.revision' => $post(fn ($w) => route('proposals.revision', $w->proposal), $coord, fn () => ['reviewer_notes' => 'x']),

        // Team
        'teams.index' => $get(fn () => route('teams.index'), $roled),
        'teams.show' => $get(fn ($w) => route('teams.show', $w->team), [...$reads, ...$team]),
        'teams.create' => $get(fn ($w) => route('teams.create', ['block_id' => $w->block->id]), [...$managers, ...$enrolled]),
        'teams.store' => $post(fn () => route('teams.store'), [...$managers, ...$enrolled], fn ($w) => ['block_id' => $w->block->id, 'name' => 'New team', 'join_mode' => 'open']),
        'teams.store#assigned-mode' => $post(fn () => route('teams.store'), $managers, fn ($w) => ['block_id' => $w->block->id, 'name' => 'New team', 'join_mode' => 'lecturer_assign']),
        'teams.join' => $post(fn ($w) => route('teams.join', $w->team), $enrolled),
        'teams.join#assigned-mode' => $post(fn ($w) => route('teams.join', $w->team), [], null, fn ($w) => $w->team->update(['join_mode' => 'lecturer_assign'])),
        'teams.leave' => $row('DELETE', fn ($w) => route('teams.leave', $w->team), $team),
        'teams.leave#active-team' => $row('DELETE', fn ($w) => route('teams.leave', $w->team), [], null, fn ($w) => $w->team->update(['status' => 'active'])),
        'teams.members.assign' => $post(fn ($w) => route('teams.members.assign', $w->team), $managers, fn ($w) => ['user_id' => $w->freeStudent->id]),
        'teams.members.assign#active-team' => $post(fn ($w) => route('teams.members.assign', $w->team), $coord, fn ($w) => ['user_id' => $w->freeStudent->id, 'reason' => 'Late'], fn ($w) => $w->team->update(['status' => 'active'])),
        'teams.members.remove' => $row('DELETE', fn ($w) => route('teams.members.remove', [$w->team, $w->mate]), [...$managers, 'student']),
        'teams.members.remove#active-team' => $row('DELETE', fn ($w) => route('teams.members.remove', [$w->team, $w->mate]), $managers, fn () => ['reason' => 'Left the program'], fn ($w) => $w->team->update(['status' => 'active'])),
        'teams.project.assign' => $post(fn ($w) => route('teams.project.assign', $w->team), [...$managers, 'student'], fn ($w) => ['project_id' => $w->project->id]),
        'teams.leadership.transfer' => $post(fn ($w) => route('teams.leadership.transfer', $w->team), [...$managers, 'student'], fn ($w) => ['user_id' => $w->mate->id]),

        // Task
        'tasks.index' => $get(fn ($w) => route('tasks.index', $w->team), [...$reads, ...$team]),
        'tasks.store' => $post(fn ($w) => route('tasks.store', $w->team), $team, fn ($w) => ['milestone_id' => $w->milestone->id, 'title' => 'x']),
        'tasks.reorder' => $row('PATCH', fn ($w) => route('tasks.reorder', $w->team), $team, fn ($w) => ['column' => 'todo', 'task_ids' => [$w->task->id]]),
        'tasks.update' => $row('PATCH', fn ($w) => route('tasks.update', $w->task), $team, fn () => ['title' => 'y']),
        'tasks.move' => $row('PATCH', fn ($w) => route('tasks.move', $w->task), $team, fn () => ['column' => 'done', 'sort_order' => 0]),
        'tasks.destroy' => $row('DELETE', fn ($w) => route('tasks.destroy', $w->task), $team),

        // Milestone
        'milestones.show' => $get(fn ($w) => route('milestones.show', $w->milestone), [...$reads, ...$enrolled]),
        'milestones.open' => $post(fn ($w) => route('milestones.open', $w->milestone), $coord),
        'milestones.close' => $post(fn ($w) => route('milestones.close', $w->milestone), $coord),
        'milestone-gates.approve' => $post(fn ($w) => route('milestone-gates.approve', $w->gate), $reviewers),
        'milestone-gates.reject' => $post(fn ($w) => route('milestone-gates.reject', $w->gate), $reviewers),
        'checklist-items.toggle' => $post(fn ($w) => route('checklist-items.toggle', $w->checklistItem), $enrolled),
        'milestones.feedback.add' => $post(fn ($w) => route('milestones.feedback.add', $w->milestone), $managers, fn ($w) => ['team_id' => $w->team->id, 'content' => 'ok']),
        'milestone-feedbacks.acknowledge' => $post(fn ($w) => route('milestone-feedbacks.acknowledge', $w->feedback), $team),
        'milestone-feedbacks.resolve' => $post(fn ($w) => route('milestone-feedbacks.resolve', $w->feedback), $team),

        // Consultation
        'consultations.index' => $get(fn ($w) => route('consultations.index', $w->team), [...$reads, ...$team]),
        'consultations.store' => $post(fn ($w) => route('consultations.store', $w->team), [...$managers, ...$team], fn ($w) => [
            'milestone_id' => $w->milestone->id, 'scheduled_at' => '2030-01-01 10:00', 'topic' => 't', 'lecturer_id' => $w->lecturer->id,
        ]),
        'consultations.hold' => $post(fn ($w) => route('consultations.hold', $w->consultation), ['admin', ...$coord, 'lecturer']),
        'consultations.cancel' => $post(fn ($w) => route('consultations.cancel', $w->consultation), ['admin', ...$coord, 'lecturer']),
        'consultations.cancel#own-request' => $post(fn ($w) => route('consultations.cancel', $w->consultation), ['admin', ...$coord, 'lecturer', 'mate'], null, fn ($w) => $w->consultation->update(['requested_by_id' => $w->mate->id])),

        // Logbook
        'logbooks.index' => $get(fn ($w) => route('logbooks.index', $w->team), [...$bl, ...$team]),
        'logbooks.activities.store' => $post(fn ($w) => route('logbooks.activities.store', $w->team), $team, fn ($w) => ['activity_date' => ($w->week)(1), 'description' => 'a', 'hours' => 2]),
        'logbooks.activities.update' => $row('PATCH', fn ($w) => route('logbooks.activities.update', [$w->draftLogbook, $w->activity]), ['student'], fn () => ['description' => 'b', 'hours' => 1]),
        'logbooks.activities.destroy' => $row('DELETE', fn ($w) => route('logbooks.activities.destroy', [$w->draftLogbook, $w->activity]), ['student']),
        'logbooks.marks.store' => $post(fn ($w) => route('logbooks.marks.store', $w->team), $team, fn ($w) => ['mark_date' => ($w->week)(1), 'reason' => 'sick']),
        'logbooks.marks.destroy' => $row('DELETE', fn ($w) => route('logbooks.marks.destroy', [$w->draftLogbook, $w->mark]), ['student']),
        'logbooks.evidence.store' => $post(fn ($w) => route('logbooks.evidence.store', [$w->draftLogbook, $w->activity]), ['student'], fn () => ['type' => 'url', 'ref' => 'https://example.test']),
        'logbooks.evidence.destroy' => $row('DELETE', fn ($w) => route('logbooks.evidence.destroy', [$w->draftLogbook, $w->evidence]), ['student']),
        'logbooks.submit' => $post(fn ($w) => route('logbooks.submit', $w->draftLogbook), ['student']),
        'logbooks.reviews.store' => $post(fn ($w) => route('logbooks.reviews.store', $w->submittedLogbook), $bl, fn () => ['version' => 1, 'comment' => 'c']),
        // One's own review only, and whoever asked for a revision or coordinates closes it.
        'logbooks.reviews.update' => $row('PATCH', fn ($w) => route('logbooks.reviews.update', [$w->submittedLogbook, $w->review]), ['lecturer'], fn () => ['comment' => 'd']),
        'logbooks.reviews.resolve' => $post(fn ($w) => route('logbooks.reviews.resolve', [$w->revisedLogbook, $w->request]), ['lecturer', ...$coord], fn () => ['reason' => 'r']),
        'logbooks.reopen' => $post(fn ($w) => route('logbooks.reopen', $w->team), $coord, fn ($w) => ['user_id' => $w->student->id, 'week_start' => ($w->week)(5), 'reason' => 'r']),
        'logbook-weeks.show' => $get(fn ($w) => route('logbook-weeks.show', $w->block), $coord),
        'logbook-weeks.settings' => $row('PUT', fn ($w) => route('logbook-weeks.settings', $w->block), $coord, fn () => ['late_after_days' => 2, 'daily_cap' => 12, 'due_days' => 1, 'stale_revision_days' => 7]),
        'logbook-weeks.exceptions.store' => $post(fn ($w) => route('logbook-weeks.exceptions.store', $w->block), $coord, fn ($w) => ['date_from' => ($w->week)(6), 'date_to' => ($w->week)(6), 'label' => 'Holiday']),
        'logbook-weeks.exceptions.destroy' => $row('DELETE', fn ($w) => route('logbook-weeks.exceptions.destroy', [$w->block, $w->block->calendarExceptions()->firstOrFail()]), $coord, null, fn ($w) => $w->block->calendarExceptions()->create(['date_from' => ($w->week)(6), 'date_to' => ($w->week)(6), 'label' => 'Holiday'])),

        'milestones.index' => $get(fn ($w) => route('milestones.index', $w->team), [...$reads, ...$team]),

        // Deliverable
        'deliverables.index' => $get(fn ($w) => route('deliverables.index', $w->team), [...$reads, ...$team]),
        'deliverables.show' => $get(fn ($w) => route('deliverables.show', $w->deliverable), [...$reads, ...$team]),
        'deliverables.files.show' => $get(fn ($w) => route('deliverables.files.show', [$w->deliverable, $w->deliverableFile]), [...$reads, ...$team], function ($w) {
            Storage::fake('deliverables');
            $w->deliverableFile = $w->deliverable->addMediaFromString('file')->usingFileName('file.txt')->toMediaCollection('deliverable_files')->uuid;
        }),
        'deliverables.store' => $post(fn ($w) => route('deliverables.store', $w->team), $team, fn ($w) => ['milestone_id' => $w->defenseMilestone->id, 'title' => 'd']),
        'deliverables.revision' => $post(fn ($w) => route('deliverables.revision', $w->deliverable), $bl, fn () => ['reason' => 'r']),
        'deliverables.accept' => $post(fn ($w) => route('deliverables.accept', $w->deliverable), $bl),
        'deliverables.reject' => $post(fn ($w) => route('deliverables.reject', $w->deliverable), $bl, fn () => ['reason' => 'r']),

        // Originality
        'originality.show' => $get(fn ($w) => route('originality.show', $w->team), [...$reads, ...$team]),
        'originality.submit' => $post(fn ($w) => route('originality.submit', $w->team), [...$managers, ...$team]),
        'originality.poll' => $post(fn ($w) => route('originality.poll', [$w->team, $w->check]), [...$managers, ...$team]),

        // Rubric
        'rubrics.index' => $get(fn ($w) => route('rubrics.index', $w->block), [...$reads, ...$enrolled]),
        'rubrics.show' => $get(fn ($w) => route('rubrics.show', $w->rubric), [...$reads, ...$enrolled]),
        'rubrics.show#unpublished' => $get(fn ($w) => route('rubrics.show', $w->rubric), $reads, fn ($w) => $w->rubric->update(['is_active' => false])),
        'rubrics.store' => $post(fn ($w) => route('rubrics.store', $w->block), [...$coord, 'lecturer'], fn ($w) => ['course_id' => $w->course->id, 'name' => 'r', 'definition' => ['criteria' => []]]),
        'rubrics.update' => $row('PUT', fn ($w) => route('rubrics.update', $w->rubric), [...$coord, 'lecturer'], fn () => ['name' => 'n']),

        // Assessment
        'assessments.store' => $post(fn ($w) => route('assessments.store', $w->team), ['lecturer'], fn ($w) => ['rubric_id' => $w->rubric->id, 'deliverable_id' => $w->deliverable->id, 'scores' => ['c1' => 3]]),
        'assessments.show' => $get(fn ($w) => route('assessments.show', $w->team), $reads),
        'assessments.show#released' => $get(fn ($w) => route('assessments.show', $w->team), [...$reads, ...$team], $released),
        'assessments.attainments' => $get(fn ($w) => route('assessments.attainments', $w->team), $reads),
        'assessments.attainments#released' => $get(fn ($w) => route('assessments.attainments', $w->team), [...$reads, ...$team], $released),

        // Peer, self and reflection
        'peer-assessments.index' => $get($peerUrl('peer-assessments.index'), $team),
        'peer-assessments.store' => $post($peerUrl('peer-assessments.store'), $team, fn ($w) => ['evaluatee_id' => $w->mate->id, 'responses' => $peer]),
        'self-assessments.store' => $post($peerUrl('self-assessments.store'), $team, fn () => ['responses' => $peer]),
        'reflections.store' => $post($peerUrl('reflections.store'), $team, fn () => ['responses' => ['what_went_well' => 'a', 'what_to_improve' => 'b', 'learning_outcome' => 'c']]),

        // Contribution
        'contributions.show' => $get(fn ($w) => route('contributions.show', $w->team), $results),
        'contributions.show#released' => $get(fn ($w) => route('contributions.show', $w->team), [...$results, ...$team], $released),
        'contributions.recalculate' => $post(fn ($w) => route('contributions.recalculate', $w->team), $results),

        // Analytics
        'analytics.block' => $get(fn ($w) => route('analytics.block', $w->block), $reads),
        'analytics.program' => $get(fn ($w) => route('analytics.program', $w->programA), ['admin', 'kajur', 'kaprodi', 'coordinator']),
        'analytics.department' => $get(fn ($w) => route('analytics.department', $w->departmentA), ['admin', 'kajur']),

        // Defense
        'defense.show' => $get($defenseUrl('defense.show'), [...$reads, ...$team, 'outsideLecturer']),
        'defense.schedule' => $post($defenseUrl('defense.schedule'), ['admin', ...$coord], fn () => ['scheduled_at' => '2030-01-01 10:00']),
        'defense.score' => $post(fn ($w) => route('defense.score', $w->defense), ['lecturer2', 'outsideLecturer'], $score),
        'defense.verdict' => $post(fn ($w) => route('defense.verdict', $w->defense), ['blockCoordinator'], fn () => ['verdict' => 'pass']),

        // Expo
        'expo.show' => $get(fn ($w) => route('expo.show', $w->team), [...$reads, ...$team]),
        'expo.feedback' => $post(fn ($w) => route('expo.feedback', $w->team), [...$reads, 'otherStudent'], fn () => ['rating' => 4]),
        'expo.industry-feedback' => $post(fn ($w) => route('expo.industry-feedback', $w->team), ['admin', ...$coord], fn () => ['organization' => 'PT', 'rating' => 4]),

        // Teaching evaluation
        'teaching-evaluations.index' => $get(fn ($w) => route('teaching-evaluations.index', $w->block), $enrolled),
        'teaching-evaluations.block' => $post(fn ($w) => route('teaching-evaluations.block', $w->block), $enrolled, fn () => ['responses' => ['overall' => 4, 'relevance' => 4, 'methodology' => 4, 'support' => 4]]),
        'teaching-evaluations.lecturer' => $post(fn ($w) => route('teaching-evaluations.lecturer', $w->block), $enrolled, fn ($w) => ['lecturer_id' => $w->lecturer->id, 'responses' => ['teaching_quality' => 4, 'feedback_quality' => 4, 'availability' => 4]]),
        'teaching-evaluations.lecturer#not-in-block' => $post(fn ($w) => route('teaching-evaluations.lecturer', $w->block), [], fn ($w) => ['lecturer_id' => $w->outsideLecturer->id]),

        // OBE report
        'obe-reports.show' => $get(fn ($w) => route('obe-reports.show', $w->block), $reads),
        'obe-reports.generate' => $post(fn ($w) => route('obe-reports.generate', $w->block), $blockSetup),
        'obe-reports.finalize' => $post(fn ($w) => route('obe-reports.finalize', $w->obeReport), ['kaprodi']),

        // Reports
        'reports.index' => $get(fn ($w) => route('reports.index', $w->block), $reads),
        'reports.grades' => $get(fn ($w) => route('reports.grades', $w->block), $results),
        'reports.grades#released' => $get(fn ($w) => route('reports.grades', $w->block), $reads, $released),
        'reports.logbook' => $get(fn ($w) => route('reports.logbook', $w->team), $bl),
        'reports.obe-pdf' => $get(fn ($w) => route('reports.obe-pdf', $w->block), $reads),

        // Showcase curation
        'showcase.publish' => $post(fn ($w) => route('showcase.publish', $w->project), $blockSetup),
        'showcase.feature' => $post(fn ($w) => route('showcase.feature', $w->project), $blockSetup),
        'showcase.unfeature' => $post(fn ($w) => route('showcase.unfeature', $w->project), $blockSetup),
        'showcase.moderation' => $get(fn () => route('showcase.moderation'), ['admin', 'kaprodi', 'otherKaprodi', 'coordinator', 'otherCoordinator', 'blockCoordinator']),
        'showcase.comments.approve' => $post(fn ($w) => route('showcase.comments.approve', $w->comment), $blockSetup),
        'showcase.comments.reject' => $post(fn ($w) => route('showcase.comments.reject', $w->comment), $blockSetup),

        // Audit log and settings
        'audit-log.index' => $get(fn () => route('audit-log.index'), ['admin']),
        'admin.settings' => $get(fn () => route('admin.settings'), ['admin']),
        'admin.settings.update' => $post(fn () => route('admin.settings.update'), ['admin'], fn () => ['siakad_login_enabled' => true]),

        // Academic terms
        'admin.terms.index' => $get(fn () => route('admin.terms.index'), ['admin']),
        'admin.terms.store' => $post(fn () => route('admin.terms.store'), ['admin'], fn () => [
            'semester_type' => 'even', 'academic_year' => 2040, 'start_date' => '2041-02-01', 'end_date' => '2041-06-30',
        ]),
        'admin.terms.update' => $row('PATCH', fn ($w) => route('admin.terms.update', $w->term), ['admin'], fn () => [
            'semester_type' => 'even', 'academic_year' => 2040, 'start_date' => '2041-02-01', 'end_date' => '2041-06-30',
        ]),
        'admin.terms.destroy' => $row('DELETE', fn ($w) => route('admin.terms.destroy', $w->term), ['admin']),

        'admin.terms.activate' => $post(fn ($w) => route('admin.terms.activate', $w->term), ['admin'], fn () => ['acknowledged' => true]),

        'admin.terms.close' => $post(fn ($w) => route('admin.terms.close', $w->term), ['admin']),
        'admin.terms.reopen' => $post(fn ($w) => route('admin.terms.reopen', $w->term), ['admin'], fn () => ['reason' => 'r']),

        // Staff accounts
        'admin.staff.index' => $get(fn () => route('admin.staff.index'), ['admin']),
        'admin.staff.store' => $post(fn () => route('admin.staff.store'), ['admin'], fn () => [
            'name' => 'New', 'email' => 'new@polinema.ac.id', 'roles' => ['lecturer'],
        ]),
        'admin.staff.import' => $post(fn () => route('admin.staff.import'), ['admin'], fn () => [
            'file' => UploadedFile::fake()->createWithContent('staff.csv', "name,email,roles\nNew,new@polinema.ac.id,lecturer\n"),
        ]),
        'admin.staff.update' => $row('PATCH', fn ($w) => route('admin.staff.update', $w->lecturer), ['admin'], fn () => [
            'name' => 'Renamed', 'roles' => ['lecturer'],
        ]),
    ];
}
