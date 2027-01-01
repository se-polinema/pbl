<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DefenseController;
use App\Http\Controllers\ExpoController;
use App\Http\Controllers\OriginalityController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\BlockCloneController;
use App\Http\Controllers\ObeReportController;
use App\Http\Controllers\TeachingEvaluationController;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\ClassGroupController;
use App\Http\Controllers\ClassRosterController;
use App\Http\Controllers\ConsultationController;
use App\Http\Controllers\ContributionController;
use App\Http\Controllers\PeerAssessmentController;
use App\Http\Controllers\DeliverableController;
use App\Http\Controllers\DeliverableFileController;
use App\Http\Controllers\LogbookController;
use App\Http\Controllers\LogbookWeekController;
use App\Http\Controllers\MilestoneController;
use App\Http\Controllers\MyHistoryController;
use App\Http\Controllers\MyTeamController;
use App\Http\Controllers\NewTermRosterController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectFollowController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewQueueController;
use App\Http\Controllers\RubricController;
use App\Http\Controllers\ShowcaseCurationController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\Admin\AcademicTermController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StaffUserController;
use App\Http\Controllers\Auth\DemoGoogleController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\SiakadLoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SemesterController;
use App\Http\Controllers\StudentImportController;
use App\Http\Controllers\Showcase\ShowcaseController;
use App\Http\Controllers\Showcase\ClapController;
use App\Http\Controllers\Showcase\CommentController;
use Illuminate\Support\Facades\Route;

// Google OAuth
Route::middleware(['guest', 'throttle:oauth'])->group(function () {
    Route::get('auth/google', [GoogleController::class, 'redirect'])->name('auth.google');
    Route::get('auth/google/callback', [GoogleController::class, 'callback'])->name('auth.google.callback');
    // 404 unless enabled, which is possible only in local and testing.
    Route::get('auth/google/demo', [DemoGoogleController::class, 'show'])->name('auth.google.demo');
    Route::post('auth/google/demo', [DemoGoogleController::class, 'store'])->name('auth.google.demo.store');
});

// SIAKAD Student Login
Route::get('login/siakad', [SiakadLoginController::class, 'show'])->name('login.siakad')->middleware('guest');
Route::post('login/siakad', [SiakadLoginController::class, 'login'])->name('login.siakad.post')->middleware(['guest', 'throttle:siakad-login']);
// 404 unless the demo driver is on, which is possible only in local and testing.
Route::post('login/siakad/demo', [SiakadLoginController::class, 'demo'])->name('login.siakad.demo')->middleware(['guest', 'throttle:oauth']);

// Public Showcase (no auth required)
Route::get('/', [ShowcaseController::class, 'home'])->name('showcase.home');
Route::get('/showcase', [ShowcaseController::class, 'browse'])->name('showcase.browse');
Route::get('/showcase/{slug}', [ShowcaseController::class, 'show'])->name('showcase.show');
Route::post('/showcase/{project}/clap', [ClapController::class, 'store'])->name('showcase.clap')->middleware('throttle:showcase-clap');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// The living reference of Components/ui (PRD-06, DS-20). Unnamed, so no browser is told about it.
Route::get('/_ui', function () {
    abort_unless(app()->environment('local'), 404);

    return Inertia\Inertia::render('Dev/Ui');
});

// Signed-in users of every role. Each action authorizes itself through a policy
// (PRD-02); role middleware below is only the second line of defense.
// `verified` only ever holds back partners, the one group that confirms by mail.
Route::middleware(['auth', 'verified'])->scopeBindings()->group(function () {
    // Staff-only areas. Registered first so /blocks/create precedes /blocks/{block}.
    Route::middleware('role:lecturer|program_coordinator|kaprodi|kajur|admin')->group(function () {
        Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
        Route::get('/review', [ReviewQueueController::class, 'index'])->name('review.index');
        Route::get('/classes', [ClassGroupController::class, 'index'])->name('classes.index');
        Route::post('/classes', [ClassGroupController::class, 'store'])->name('classes.store');
        Route::get('/classes/roll-up', [NewTermRosterController::class, 'rollUp'])->name('classes.rollup');
        Route::post('/classes/roll-up', [NewTermRosterController::class, 'storeRollUp'])->name('classes.rollup.store');
        Route::get('/classes/upload', [NewTermRosterController::class, 'upload'])->name('classes.upload');
        Route::post('/classes/upload', [NewTermRosterController::class, 'preview'])->name('classes.upload.preview');
        Route::post('/classes/upload/confirm', [NewTermRosterController::class, 'storeUpload'])->name('classes.upload.store');
        Route::get('/classes/{classGroup}', [ClassRosterController::class, 'show'])->name('classes.show');
        Route::post('/classes/{classGroup}/students', [ClassRosterController::class, 'store'])->name('classes.students.store');
        // A user is not nested under a class by a relation, so no scoped binding.
        Route::delete('/classes/{classGroup}/students/{user}', [ClassRosterController::class, 'destroy'])
            ->withoutScopedBindings()->name('classes.students.destroy');
        Route::put('/classes/{classGroup}/students/{user}/status', [ClassRosterController::class, 'status'])
            ->withoutScopedBindings()->name('classes.students.status');
        Route::patch('/classes/{classGroup}', [ClassGroupController::class, 'update'])->name('classes.update');
        Route::delete('/classes/{classGroup}', [ClassGroupController::class, 'destroy'])->name('classes.destroy');
        Route::get('/blocks/create', [BlockController::class, 'create'])->name('blocks.create');
        Route::post('/blocks', [BlockController::class, 'store'])->name('blocks.store');
        Route::post('/blocks/{block}/enroll', [BlockController::class, 'enroll'])->name('blocks.enroll');
        Route::post('/blocks/{block}/enroll-class', [BlockController::class, 'enrollClass'])->name('blocks.enroll-class');
        Route::put('/blocks/{block}/lecturers/{blockLecturer}/classes', [BlockController::class, 'assignClasses'])
            ->name('blocks.lecturers.classes');
        Route::patch('/blocks/{block}/enrollments/{enrollment}/class', [BlockController::class, 'moveClass'])
            ->scopeBindings()->name('blocks.enrollments.class');
        Route::post('/proposals/{proposal}/approve', [ProjectController::class, 'approve'])->name('proposals.approve');
        Route::post('/proposals/{proposal}/reject', [ProjectController::class, 'reject'])->name('proposals.reject');
        Route::post('/proposals/{proposal}/revision', [ProjectController::class, 'requestRevision'])->name('proposals.revision');
        Route::post('/teams/{team}/members', [TeamController::class, 'assignMember'])->name('teams.members.assign');
        Route::post('/milestones/{milestone}/open', [MilestoneController::class, 'open'])->name('milestones.open');
        Route::post('/milestones/{milestone}/close', [MilestoneController::class, 'close'])->name('milestones.close');
        Route::post('/milestone-gates/{gate}/approve', [MilestoneController::class, 'approveGate'])->name('milestone-gates.approve');
        Route::post('/milestone-gates/{gate}/reject', [MilestoneController::class, 'rejectGate'])->name('milestone-gates.reject');
        Route::post('/milestones/{milestone}/feedback', [MilestoneController::class, 'addFeedback'])->name('milestones.feedback.add');
        Route::post('/deliverables/{deliverable}/revision', [DeliverableController::class, 'requestRevision'])->name('deliverables.revision');
        Route::post('/deliverables/{deliverable}/accept', [DeliverableController::class, 'accept'])->name('deliverables.accept');
        Route::post('/deliverables/{deliverable}/reject', [DeliverableController::class, 'reject'])->name('deliverables.reject');
        Route::post('/blocks/{block}/rubrics', [RubricController::class, 'store'])->name('rubrics.store');
        Route::put('/rubrics/{rubric}', [RubricController::class, 'update'])->name('rubrics.update');
        Route::post('/teams/{team}/assessments', [AssessmentController::class, 'store'])->name('assessments.store');
        Route::post('/logbooks/{logbook}/reviews', [LogbookController::class, 'storeReview'])->name('logbooks.reviews.store');
        Route::patch('/logbooks/{logbook}/reviews/{review}', [LogbookController::class, 'updateReview'])->name('logbooks.reviews.update');
        Route::post('/logbooks/{logbook}/reviews/{review}/resolve', [LogbookController::class, 'resolveRevision'])->name('logbooks.reviews.resolve');
        Route::post('/teams/{team}/logbooks/reopen', [LogbookController::class, 'reopen'])->name('logbooks.reopen');
        Route::get('/blocks/{pblBlock}/logbook-weeks', [LogbookWeekController::class, 'show'])->name('logbook-weeks.show');
        Route::put('/blocks/{pblBlock}/logbook-weeks/settings', [LogbookWeekController::class, 'updateSettings'])->name('logbook-weeks.settings');
        Route::post('/blocks/{pblBlock}/logbook-weeks/exceptions', [LogbookWeekController::class, 'storeException'])->name('logbook-weeks.exceptions.store');
        Route::delete('/blocks/{pblBlock}/logbook-weeks/exceptions/{exception}', [LogbookWeekController::class, 'destroyException'])->name('logbook-weeks.exceptions.destroy')->withoutScopedBindings();
        Route::post('/consultations/{consultation}/hold', [ConsultationController::class, 'markHeld'])->name('consultations.hold');
        Route::post('/teams/{team}/contributions/recalculate', [ContributionController::class, 'recalculate'])->name('contributions.recalculate');
        Route::get('/analytics/blocks/{pblBlock}', [AnalyticsController::class, 'block'])->name('analytics.block');
        Route::get('/analytics/programs/{studyProgram}', [AnalyticsController::class, 'program'])->name('analytics.program');
        Route::get('/analytics/departments/{department}', [AnalyticsController::class, 'department'])->name('analytics.department');
        Route::post('/teams/{team}/milestones/{milestone}/defense/schedule', [DefenseController::class, 'schedule'])->name('defense.schedule');
        Route::post('/defenses/{defense}/score', [DefenseController::class, 'score'])->name('defense.score');
        Route::post('/defenses/{defense}/verdict', [DefenseController::class, 'verdict'])->name('defense.verdict');
        Route::post('/teams/{team}/expo/industry-feedback', [ExpoController::class, 'industryFeedback'])->name('expo.industry-feedback');
        Route::get('/blocks/{pblBlock}/obe-report', [ObeReportController::class, 'show'])->name('obe-reports.show');
        Route::post('/blocks/{pblBlock}/obe-report/generate', [ObeReportController::class, 'generate'])->name('obe-reports.generate');
        Route::post('/obe-reports/{obeReport}/finalize', [ObeReportController::class, 'finalize'])->name('obe-reports.finalize');
        Route::post('/blocks/{pblBlock}/clone', [BlockCloneController::class, 'store'])->name('blocks.clone');
        Route::post('/projects/{project}/showcase/publish', [ShowcaseCurationController::class, 'publish'])->name('showcase.publish');
        Route::post('/projects/{project}/showcase/feature', [ShowcaseCurationController::class, 'feature'])->name('showcase.feature');
        Route::post('/projects/{project}/showcase/unfeature', [ShowcaseCurationController::class, 'unfeature'])->name('showcase.unfeature');
        Route::get('/showcase/moderation/pending', [ShowcaseCurationController::class, 'pendingComments'])->name('showcase.moderation');
        Route::post('/showcase/comments/{projectComment}/approve', [ShowcaseCurationController::class, 'approveComment'])->name('showcase.comments.approve');
        Route::post('/showcase/comments/{projectComment}/reject', [ShowcaseCurationController::class, 'rejectComment'])->name('showcase.comments.reject');
        Route::get('/blocks/{pblBlock}/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/blocks/{pblBlock}/reports/grades.xlsx', [ReportController::class, 'gradeExcel'])->name('reports.grades');
        Route::get('/teams/{team}/reports/logbook.xlsx', [ReportController::class, 'logbookExcel'])->name('reports.logbook');
        Route::get('/blocks/{pblBlock}/reports/obe.pdf', [ReportController::class, 'obePdf'])->name('reports.obe-pdf');
        Route::get('/blocks/{pblBlock}/import-students', [StudentImportController::class, 'show'])->name('students.import');
        Route::post('/blocks/{pblBlock}/import-students', [StudentImportController::class, 'import'])->name('students.import.post');
    });

    // Admin only. Everything under /admin goes inside this group.
    Route::middleware('role:admin')->group(function () {
        Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');

        Route::prefix('admin')->group(function () {
            Route::get('/settings', [SettingsController::class, 'index'])->name('admin.settings');
            Route::post('/settings', [SettingsController::class, 'update'])->name('admin.settings.update');

            Route::get('/terms', [AcademicTermController::class, 'index'])->name('admin.terms.index');
            Route::post('/terms', [AcademicTermController::class, 'store'])->name('admin.terms.store');
            Route::patch('/terms/{academicTerm}', [AcademicTermController::class, 'update'])->name('admin.terms.update');
            Route::delete('/terms/{academicTerm}', [AcademicTermController::class, 'destroy'])->name('admin.terms.destroy');
            Route::post('/terms/{academicTerm}/activate', [AcademicTermController::class, 'activate'])->name('admin.terms.activate');
            Route::post('/terms/{academicTerm}/close', [AcademicTermController::class, 'close'])->name('admin.terms.close');
            Route::post('/terms/{academicTerm}/reopen', [AcademicTermController::class, 'reopen'])->name('admin.terms.reopen');

            Route::get('/staff', [StaffUserController::class, 'index'])->name('admin.staff.index');
            Route::post('/staff', [StaffUserController::class, 'store'])->name('admin.staff.store');
            Route::post('/staff/import', [StaffUserController::class, 'import'])->name('admin.staff.import');
            Route::patch('/staff/{user}', [StaffUserController::class, 'update'])->name('admin.staff.update');
        });
    });

    // Semester switcher — writes active_term_id to session
    Route::post('/semester', [SemesterController::class, 'update'])->name('semester.update');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // The student's own team
    Route::get('/my/team', [MyTeamController::class, 'team'])->name('my.team');
    Route::get('/my/logbook', [MyTeamController::class, 'logbook'])->name('my.logbook');
    Route::get('/my/tasks', [MyTeamController::class, 'tasks'])->name('my.tasks');
    Route::get('/my/history', MyHistoryController::class)->name('my.history');

    // PBL Blocks
    Route::get('/blocks', [BlockController::class, 'index'])->name('blocks.index');
    Route::get('/blocks/{block}', [BlockController::class, 'show'])->name('blocks.show');

    // Projects & Proposals
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::get('/projects/{project}/revise', [ProjectController::class, 'revise'])->name('projects.revise');
    Route::put('/projects/{project}/proposal', [ProjectController::class, 'resubmit'])->name('projects.resubmit');

    // Teams
    Route::get('/teams', [TeamController::class, 'index'])->name('teams.index');
    Route::get('/teams/create', [TeamController::class, 'create'])->name('teams.create');
    Route::post('/teams', [TeamController::class, 'store'])->name('teams.store');
    Route::get('/teams/{team}', [TeamController::class, 'show'])->name('teams.show');
    Route::post('/teams/{team}/join', [TeamController::class, 'join'])->name('teams.join');
    Route::delete('/teams/{team}/leave', [TeamController::class, 'leave'])->name('teams.leave');
    Route::delete('/teams/{team}/members/{user}', [TeamController::class, 'removeMember'])->name('teams.members.remove');
    Route::post('/teams/{team}/project', [TeamController::class, 'assignProject'])->name('teams.project.assign');
    Route::post('/teams/{team}/transfer-leadership', [TeamController::class, 'transferLeadership'])->name('teams.leadership.transfer');

    // Tasks (Kanban)
    Route::get('/teams/{team}/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::post('/teams/{team}/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::patch('/teams/{team}/tasks/reorder', [TaskController::class, 'reorder'])->name('tasks.reorder');
    Route::patch('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::patch('/tasks/{task}/move', [TaskController::class, 'move'])->name('tasks.move');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    // Milestones
    Route::get('/milestones/{milestone}', [MilestoneController::class, 'show'])->name('milestones.show');
    Route::post('/checklist-items/{item}/toggle', [MilestoneController::class, 'toggleChecklist'])->name('checklist-items.toggle');
    Route::post('/milestone-feedbacks/{feedback}/acknowledge', [MilestoneController::class, 'acknowledgeFeedback'])->name('milestone-feedbacks.acknowledge');
    Route::post('/milestone-feedbacks/{feedback}/resolve', [MilestoneController::class, 'resolveFeedback'])->name('milestone-feedbacks.resolve');

    Route::get('/teams/{team}/milestones', [MilestoneController::class, 'index'])->name('milestones.index');

    // Deliverables
    Route::get('/teams/{team}/deliverables', [DeliverableController::class, 'index'])->name('deliverables.index');
    Route::post('/teams/{team}/deliverables', [DeliverableController::class, 'store'])->name('deliverables.store');
    Route::get('/deliverables/{deliverable}', [DeliverableController::class, 'show'])->name('deliverables.show');
    Route::get('/deliverables/{deliverable}/files/{file}', [DeliverableFileController::class, 'show'])
        ->whereUuid('file')->name('deliverables.files.show');

    // Rubrics
    Route::get('/blocks/{block}/rubrics', [RubricController::class, 'index'])->name('rubrics.index');
    Route::get('/rubrics/{rubric}', [RubricController::class, 'show'])->name('rubrics.show');

    // Assessments & attainments
    Route::get('/teams/{team}/assessments', [AssessmentController::class, 'show'])->name('assessments.show');
    Route::get('/teams/{team}/attainments', [AssessmentController::class, 'attainments'])->name('assessments.attainments');

    // Logbook
    Route::get('/teams/{team}/logbooks', [LogbookController::class, 'index'])->name('logbooks.index');
    Route::post('/teams/{team}/logbooks/activities', [LogbookController::class, 'storeActivity'])->name('logbooks.activities.store');
    Route::patch('/logbooks/{logbook}/activities/{activity}', [LogbookController::class, 'updateActivity'])->name('logbooks.activities.update');
    Route::delete('/logbooks/{logbook}/activities/{activity}', [LogbookController::class, 'destroyActivity'])->name('logbooks.activities.destroy');
    Route::post('/logbooks/{logbook}/activities/{activity}/evidence', [LogbookController::class, 'storeEvidence'])->name('logbooks.evidence.store');
    Route::delete('/logbooks/{logbook}/evidence/{evidence}', [LogbookController::class, 'destroyEvidence'])->name('logbooks.evidence.destroy')->withoutScopedBindings();
    Route::post('/teams/{team}/logbooks/marks', [LogbookController::class, 'storeMark'])->name('logbooks.marks.store');
    Route::delete('/logbooks/{logbook}/marks/{mark}', [LogbookController::class, 'destroyMark'])->name('logbooks.marks.destroy');
    Route::post('/logbooks/{logbook}/submit', [LogbookController::class, 'submit'])->name('logbooks.submit');

    // Consultations
    Route::get('/teams/{team}/consultations', [ConsultationController::class, 'index'])->name('consultations.index');
    Route::post('/teams/{team}/consultations', [ConsultationController::class, 'store'])->name('consultations.store');
    Route::post('/consultations/{consultation}/cancel', [ConsultationController::class, 'cancel'])->name('consultations.cancel');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->whereUuid('id')->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Peer / Self / Reflection
    Route::get('/teams/{team}/milestones/{milestone}/peer-assessments', [PeerAssessmentController::class, 'index'])->name('peer-assessments.index');
    Route::post('/teams/{team}/milestones/{milestone}/peer-assessments', [PeerAssessmentController::class, 'storePeer'])->name('peer-assessments.store');
    Route::post('/teams/{team}/milestones/{milestone}/self-assessment', [PeerAssessmentController::class, 'storeSelf'])->name('self-assessments.store');
    Route::post('/teams/{team}/milestones/{milestone}/reflection', [PeerAssessmentController::class, 'storeReflection'])->name('reflections.store');

    // Contributions
    Route::get('/teams/{team}/contributions', [ContributionController::class, 'show'])->name('contributions.show');

    // Defense (Sidang)
    Route::get('/teams/{team}/milestones/{milestone}/defense', [DefenseController::class, 'show'])->name('defense.show');

    // Expo
    Route::get('/teams/{team}/expo', [ExpoController::class, 'show'])->name('expo.show');
    Route::post('/teams/{team}/expo/feedback', [ExpoController::class, 'feedback'])->name('expo.feedback');

    // Originality
    Route::get('/teams/{team}/originality', [OriginalityController::class, 'show'])->name('originality.show');
    Route::post('/teams/{team}/originality/submit', [OriginalityController::class, 'submit'])->name('originality.submit');
    Route::post('/teams/{team}/originality/{originalityCheck}/poll', [OriginalityController::class, 'poll'])->name('originality.poll');

    // Teaching Evaluations
    Route::get('/blocks/{pblBlock}/teaching-evaluation', [TeachingEvaluationController::class, 'index'])->name('teaching-evaluations.index');
    Route::post('/blocks/{pblBlock}/teaching-evaluation/block', [TeachingEvaluationController::class, 'storeBlock'])->name('teaching-evaluations.block');
    Route::post('/blocks/{pblBlock}/teaching-evaluation/lecturer', [TeachingEvaluationController::class, 'storeLecturer'])->name('teaching-evaluations.lecturer');

    // Project Follows
    Route::post('/projects/{project}/follow', [ProjectFollowController::class, 'store'])->name('projects.follow');
    Route::delete('/projects/{project}/follow', [ProjectFollowController::class, 'destroy'])->name('projects.unfollow');

    // Showcase comments need a sign-in and stay moderated (D20).
    Route::post('/showcase/{project}/comments', [CommentController::class, 'store'])->name('showcase.comments.store')->middleware('throttle:showcase-comment');
});

require __DIR__.'/auth.php';
