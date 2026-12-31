<?php

use App\Enums\BlockStatus;
use App\Enums\CommentStatus;
use App\Enums\ConsultationStatus;
use App\Enums\DefenseStatus;
use App\Enums\DefenseVerdict;
use App\Enums\DemoCondition;
use App\Enums\DeliverableStatus;
use App\Enums\DeliverableVersionStatus;
use App\Enums\EvidenceVerificationStatus;
use App\Enums\FeedbackStatus;
use App\Enums\GateStatus;
use App\Enums\LogbookStatus;
use App\Enums\MilestoneStatus;
use App\Enums\ObeReportStatus;
use App\Enums\OriginalityStatus;
use App\Enums\ProjectStatus;
use App\Enums\ProjectVisibility;
use App\Enums\ProposalStatus;
use App\Enums\RevisionRequestStatus;
use App\Enums\TaskColumn;
use App\Enums\TeamStatus;
use App\Models;
use App\Services\ContributionService;
use App\Services\GradingService;
use Database\Seeders\Demo\DemoSeeder;
use Database\Seeders\Demo\DemoWorld;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

function demoUser(string $key): Models\User
{
    return Models\User::where('email', DemoWorld::email($key))->firstOrFail();
}

function runningTeam(): Models\Team
{
    return Models\Team::where('name', 'Tim Garuda')->firstOrFail();
}

/** Opens each page and asserts it responds with the named prop holding something. */
function assertPagesHaveData($test, Models\User $user, array $pages, array $session = []): void
{
    foreach ($pages as [$url, $prop]) {
        app()->forgetScopedInstances(); // each request resolves the selected term anew
        $test->actingAs($user)->withSession($session)->get($url)
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => expect(data_get($page->toArray()['props'], $prop))
                ->not->toBeEmpty("{$url} has no {$prop} for {$user->email}"));
    }
}

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('deliverables');
    Http::preventStrayRequests();
    config(['inertia.ssr.enabled' => false]); // no render server in tests
});

it('keeps reference data separate, account free and repeatable', function () {
    $this->seed(ReferenceSeeder::class);
    $this->seed(ReferenceSeeder::class);

    expect(Models\User::count())->toBe(0)
        ->and(Spatie\Permission\Models\Role::pluck('name')->all())->toEqualCanonicalizing(ReferenceSeeder::ROLES);
});

it('refuses to seed demo data outside local and testing', function (string $seeder) {
    $this->app['env'] = 'production';

    expect(fn () => $this->artisan('db:seed', ['--class' => $seeder, '--force' => true])->run())
        ->toThrow(RuntimeException::class);
    expect(Models\User::count())->toBe(0);
})->with([
    DemoSeeder::class,
    Database\Seeders\Demo\IdentityDemoSeeder::class,
]);

it('creates only reference data when the full seed runs in production', function () {
    $this->app['env'] = 'production';

    $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

    expect(Models\User::count())->toBe(0)->and(Spatie\Permission\Models\Role::count())->toBeGreaterThan(0);
});

it('has a working factory for every model', function () {
    foreach (glob(app_path('Models/*.php')) as $file) {
        $model = 'App\\Models\\'.basename($file, '.php');

        expect($model::factory()->create()->exists)->toBeTrue($model);
    }
});

it('seeds the whole scenario', function () {
    $this->seed();

    // Re-running changes nothing.
    $users = Models\User::count();
    $this->seed();
    expect(Models\User::count())->toBe($users);

    // Accounts
    expect(Models\User::where('email', 'not like', '%@'.DemoWorld::DOMAIN)->count())->toBe(0)
        ->and(Models\User::role('student')->where('nim', 'not like', '99%')->count())->toBe(0);
    expect(Illuminate\Support\Facades\Hash::check(config('demo.password'), demoUser('admin')->password))->toBeTrue();

    // Except those who have never signed in, so that the states without notifications exist.
    $unsigned = [
        DemoWorld::nim(DemoCondition::NeverSignedIn->student()),
        DemoWorld::nim(DemoCondition::NameEmpty->student()),
    ];

    foreach (Models\User::all() as $user) {
        if (in_array($user->nim, $unsigned, true)) {
            expect($user->notifications()->count())->toBe(0, $user->email);

            continue;
        }

        expect($user->unreadNotifications()->count())->toBeGreaterThan(0, $user->email)
            ->and($user->readNotifications()->count())->toBeGreaterThan(0, $user->email);
    }

    // Audit log
    $activities = Spatie\Activitylog\Models\Activity::all();
    expect($activities)->not->toBeEmpty();
    expect($activities->toJson())->not->toContain('$2y$')->not->toContain('password');

    // Every status appears somewhere.
    $statuses = [
        [Models\PblBlock::class, 'status', BlockStatus::class],
        [Models\ProjectComment::class, 'status', CommentStatus::class],
        [Models\Consultation::class, 'status', ConsultationStatus::class],
        [Models\Defense::class, 'status', DefenseStatus::class],
        [Models\Defense::class, 'verdict', DefenseVerdict::class],
        [Models\Deliverable::class, 'status', DeliverableStatus::class],
        [Models\DeliverableVersion::class, 'status', DeliverableVersionStatus::class],
        [Models\LogbookEvidence::class, 'verification_status', EvidenceVerificationStatus::class],
        [Models\MilestoneFeedback::class, 'status', FeedbackStatus::class],
        [Models\MilestoneGate::class, 'status', GateStatus::class],
        [Models\Logbook::class, 'status', LogbookStatus::class],
        [Models\Milestone::class, 'status', MilestoneStatus::class],
        [Models\ObeReport::class, 'status', ObeReportStatus::class],
        [Models\OriginalityCheck::class, 'status', OriginalityStatus::class],
        [Models\Project::class, 'status', ProjectStatus::class],
        [Models\Project::class, 'visibility', ProjectVisibility::class],
        [Models\ProjectProposal::class, 'status', ProposalStatus::class],
        [Models\RevisionRequest::class, 'status', RevisionRequestStatus::class],
        [Models\Task::class, 'column', TaskColumn::class],
        [Models\Team::class, 'status', TeamStatus::class],
    ];

    foreach ($statuses as [$model, $column, $enum]) {
        foreach ($enum::cases() as $case) {
            expect($model::where($column, $case)->exists())->toBeTrue("No {$model} with {$column} {$case->value}");
        }
    }

    // The strong and the weak student of one team end up with different grades.
    $team   = runningTeam();
    $grade  = app(GradingService::class)->integratedProjectScore($team);
    $grades = app(ContributionService::class);
    expect($grade)->toBeGreaterThan(0)
        ->and($grades->individualGrade($team, demoUser('student1'), $grade))
        ->toBeGreaterThan($grades->individualGrade($team, demoUser('student5'), $grade) * 1.3);

    // Commit checks ran against the fake provider.
    expect(Models\LogbookEvidence::where('commit_hash', '!=', null)->where('verification_status', EvidenceVerificationStatus::Verified)->count())
        ->toBeGreaterThan(1);

    // Seeded deliverable files are private; showcase covers are public.
    $media = Spatie\MediaLibrary\MediaCollections\Models\Media::all();
    expect($media)->not->toBeEmpty();
    Storage::disk('deliverables')->assertExists($media->first()->getPathRelativeToRoot());
    expect(Storage::disk('public')->files('showcase-covers'))->toHaveCount(3);

    // Public showcase
    assertPagesHaveData($this, demoUser('student1'), [
        [route('showcase.home'), 'featured'],
        [route('showcase.browse'), 'projects.data'],
        [route('showcase.show', Models\Project::where('visibility', ProjectVisibility::Featured)->value('slug')), 'comments'],
    ]);

    $block    = Models\PblBlock::where('status', BlockStatus::Active)->firstOrFail();
    $finished = Models\PblBlock::where('status', BlockStatus::Completed)->firstOrFail();
    $program  = $block->studyProgram;

    $common = [
        [route('dashboard'), 'recentNotifications'],
        [route('notifications.index'), 'notifications.data'],
        [route('blocks.index'), 'blocks.data'],
        [route('projects.index'), 'projects.data'],
        [route('teams.index'), 'teams.data'],
    ];
    $teamPages = [
        [route('teams.show', $team), 'members'],
        [route('tasks.index', $team), 'tasks'],
        [route('deliverables.index', $team), 'milestones'],
        [route('logbooks.index', $team), 'logbooks.data'],
        [route('consultations.index', $team), 'consultations'],
        [route('originality.show', $team), 'checks'],
    ];

    assertPagesHaveData($this, demoUser('student1'), [
        ...$common,
        ...$teamPages,
        [route('dashboard'), 'student.team'],
        [route('dashboard'), 'student.myTasks'],
        [route('dashboard'), 'student.upcomingMilestones'],
    ]);
    // Students see grades only once their block has released them.
    $gradePages = fn (Models\Team $of) => [
        [route('contributions.show', $of), 'contributions'],
        [route('assessments.show', $of), 'assessments'],
        [route('assessments.attainments', $of), 'cpmkAttainments'],
    ];
    $finishedTeam = $finished->teams()
        ->whereHas('members', fn ($q) => $q->where('user_id', demoUser('student21')->id))
        ->firstOrFail();

    assertPagesHaveData($this, demoUser('student21'), [
        ...$gradePages($finishedTeam),
        [route('expo.show', $finished->teams()->firstOrFail()), 'feedbacks'],
        [route('teaching-evaluations.index', $finished), 'lecturers'],
    ]);

    foreach (['lecturer1', 'lecturer2', 'lecturer3'] as $lecturer) {
        assertPagesHaveData($this, demoUser($lecturer), [
            ...$common,
            [route('dashboard'), 'approver.logbooksToVerify'],
            [route('dashboard'), 'approver.gatesToApprove'],
            [route('dashboard'), 'approver.deliverablesUnderReview'],
            [route('dashboard'), 'approver.upcomingConsultations'],
        ]);
    }
    assertPagesHaveData($this, demoUser('lecturer1'), [...$teamPages, ...$gradePages($team), [route('rubrics.index', $block), 'rubrics']]);
    assertPagesHaveData($this, demoUser('lecturer5'), [[route('dashboard'), 'approver.logbooksToVerify']]);

    assertPagesHaveData($this, demoUser('coordinator'), [
        ...$common,
        [route('dashboard'), 'approver.gatesToApprove'],
        [route('dashboard'), 'staff.blockSummary'],
        [route('analytics.block', $block), 'summary.cpmk_attainments'],
        [route('reports.index', $finished), 'obeReport'],
        [route('obe-reports.show', $finished), 'report'],
        [route('students.import', $block), 'enrolled'],
    ]);
    // Comment moderation is scoped to the selected term; the pending comment sits in the previous one.
    assertPagesHaveData($this, demoUser('coordinator'), [[route('showcase.moderation'), 'comments.data']], [
        'active_term_id' => $finished->academic_term_id,
    ]);
    $this->flushSession();

    assertPagesHaveData($this, demoUser('kaprodi'), [
        ...$common,
        [route('dashboard'), 'approver.proposalsToReview'],
        [route('analytics.program', $program), 'summary.cpl_attainments'],
    ]);
    assertPagesHaveData($this, demoUser('kajur'), [
        ...$common,
        [route('dashboard'), 'approver.proposalsToReview'],
        [route('analytics.department', $program->department), 'summary.programs'],
    ]);
    assertPagesHaveData($this, demoUser('admin'), [
        [route('dashboard'), 'recentNotifications'],
        [route('notifications.index'), 'notifications.data'],
        [route('audit-log.index'), 'logs.data'],
    ]);
    $this->actingAs(demoUser('admin'))->get(route('admin.settings'))->assertOk();

    // The finished block can be cloned into the current term.
    $this->actingAs(demoUser('kaprodi'))
        ->post(route('blocks.clone', $finished), ['academic_term_id' => $block->academic_term_id])
        ->assertSessionHasNoErrors()
        ->assertRedirect();
    expect(Models\PblBlock::count())->toBe(6);
});

it('lets a demo student sign in through SIAKAD with the local demo driver', function () {
    config(['services.siakad.driver' => 'demo', 'services.siakad.enabled' => true]);
    $this->seed();

    $this->post(route('login.siakad.post'), ['nim' => DemoWorld::nim(1), 'password' => config('demo.password')])
        ->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs(demoUser('student1'));
});

it('seeds two classes in the running block and keeps every team within one class', function () {
    $this->seed();

    expect(runningTeam()->block->enrollments()->distinct()->count('class_group_id'))->toBe(2);

    foreach (Models\Team::with('members.user')->get() as $team) {
        $students = $team->members->filter(fn ($member) => $member->user->isStudent())->pluck('user_id');
        $classes = Models\Enrollment::where('pbl_block_id', $team->pbl_block_id)
            ->whereIn('user_id', $students)
            ->pluck('class_group_id')->unique()->values()->all();

        expect($classes)->toBe([$team->class_group_id], $team->name);
    }
});
