<?php

use App\Contracts\GitProvider;
use App\Models\AcademicTerm;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\GitIdentity;
use App\Models\Milestone;
use App\Models\PblBlock;
use App\Models\Repository;
use App\Models\ScheduleTemplate;
use App\Models\StudyProgram;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\ConsultationService;
use App\Services\EvidenceVerifier;
use App\Services\Git\FakeGitProvider;
use App\Services\LogbookService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

// ─── Helpers ──────────────────────────────────────────────────────────────────

function makeRoles5(): void
{
    foreach (['student', 'lecturer', 'program_coordinator', 'kaprodi', 'kajur'] as $role) {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
    }
}

function makeBlock5(): PblBlock
{
    $dept    = Department::create(['code' => 'JTI5', 'name' => 'JTI', 'short_name' => 'JTI']);
    $prodi   = StudyProgram::create(['department_id' => $dept->id, 'code' => 'TI5', 'name' => 'TI', 'short_name' => 'TI', 'level' => 'D4']);
    $term    = AcademicTerm::create(['code' => 'GJ5', 'name' => 'Ganjil 2025', 'semester_type' => 'ganjil', 'academic_year' => '2025/2026', 'start_date' => '2025-09-01', 'end_date' => '2026-01-31', 'is_active' => true]);
    $tmpl    = ScheduleTemplate::create(['name' => 'Default5', 'total_weeks' => 16, 'is_default' => false]);

    return PblBlock::create([
        'study_program_id'    => $prodi->id,
        'academic_term_id'    => $term->id,
        'schedule_template_id'=> $tmpl->id,
        'name'                => 'PBL TI S5',
        'status'              => 'active',
    ]);
}

function makeTeam5(PblBlock $block): array
{
    makeRoles5();
    $student  = User::factory()->create(['name' => 'Student5']);
    $lecturer = User::factory()->create(['name' => 'Lecturer5']);
    $student->assignRole('student');
    $lecturer->assignRole('lecturer');

    $team = Team::create([
        'pbl_block_id' => $block->id,
        'name'         => 'Tim Beta',
        'slug'         => 'tim-beta',
        'code'         => 'T-02',
        'status'       => 'active',
        'max_members'  => 5,
        'join_mode'    => 'open',
    ]);

    TeamMember::create(['team_id' => $team->id, 'user_id' => $student->id, 'role' => 'leader', 'joined_at' => now()]);
    Enrollment::create(['pbl_block_id' => $block->id, 'user_id' => $student->id, 'class_name' => '3A', 'enrolled_at' => now()]);

    return compact('team', 'student', 'lecturer');
}

function makeMilestone5(PblBlock $block, string $label = 'Proposal'): Milestone
{
    return Milestone::create([
        'pbl_block_id'          => $block->id,
        'template_milestone_id' => null,
        'label'                 => $label,
        'due_date'              => Carbon::parse('2025-09-22'),
        'week_offset'           => 4,
        'sort_order'            => 1,
        'is_gate'               => true,
        'is_proposal'           => true,
        'is_defense'            => false,
        'weight'                => 15.00,
        'status'                => 'open',
    ]);
}

function makeFakeGit(string $repoUrl, string $hash, array $data): FakeGitProvider
{
    $fake = new FakeGitProvider();
    $fake->seed($repoUrl, $hash, $data);
    return $fake;
}

// ─── LogbookService Tests ──────────────────────────────────────────────────────

it('creates a logbook entry for a team member', function () {
    $block  = makeBlock5();
    ['team' => $team, 'student' => $student] = makeTeam5($block);
    $milestone = makeMilestone5($block);

    $service = app(LogbookService::class);
    $logbook = $service->create($team, $student, $milestone, [
        'week'     => 1,
        'activity' => 'Belajar Laravel',
        'hours'    => 3.5,
    ]);

    expect($logbook->status)->toBe('draft')
        ->and($logbook->team_id)->toBe($team->id)
        ->and($logbook->user_id)->toBe($student->id);
});

it('throws when non-member tries to create logbook', function () {
    $block  = makeBlock5();
    ['team' => $team] = makeTeam5($block);
    $milestone = makeMilestone5($block);

    $outsider = User::factory()->create();
    $outsider->assignRole('student');

    $service = app(LogbookService::class);
    $service->create($team, $outsider, $milestone, ['week' => 1, 'activity' => 'x', 'hours' => 1]);
})->throws(\DomainException::class, 'not a member');

it('adds git_commit evidence to a logbook', function () {
    $block     = makeBlock5();
    ['team' => $team, 'student' => $student] = makeTeam5($block);
    $milestone = makeMilestone5($block);

    $service = app(LogbookService::class);
    $logbook = $service->create($team, $student, $milestone, ['week' => 1, 'activity' => 'x', 'hours' => 1]);
    $ev      = $service->addEvidence($logbook, ['type' => 'git_commit', 'commit_hash' => str_repeat('a', 40)]);

    expect($ev->type)->toBe('git_commit')
        ->and($ev->commit_hash)->toBe(str_repeat('a', 40));
});

it('throws when adding evidence to a locked logbook', function () {
    $block     = makeBlock5();
    ['team' => $team, 'student' => $student] = makeTeam5($block);
    $milestone = makeMilestone5($block);

    $service = app(LogbookService::class);
    $logbook = $service->create($team, $student, $milestone, ['week' => 1, 'activity' => 'x', 'hours' => 1]);
    $service->addEvidence($logbook, ['type' => 'url', 'ref' => 'https://example.com']);
    $service->submit($logbook, app(EvidenceVerifier::class));

    $service->addEvidence($logbook, ['type' => 'url', 'ref' => 'https://another.com']);
})->throws(\DomainException::class, 'locked');

it('throws when submitting logbook with no evidence', function () {
    $block     = makeBlock5();
    ['team' => $team, 'student' => $student] = makeTeam5($block);
    $milestone = makeMilestone5($block);

    $service = app(LogbookService::class);
    $logbook = $service->create($team, $student, $milestone, ['week' => 1, 'activity' => 'x', 'hours' => 1]);
    $service->submit($logbook, app(EvidenceVerifier::class));
})->throws(\DomainException::class, 'evidence');

it('submits logbook and locks it', function () {
    $block     = makeBlock5();
    ['team' => $team, 'student' => $student] = makeTeam5($block);
    $milestone = makeMilestone5($block);

    $service = app(LogbookService::class);
    $logbook = $service->create($team, $student, $milestone, ['week' => 1, 'activity' => 'x', 'hours' => 1]);
    $service->addEvidence($logbook, ['type' => 'url', 'ref' => 'https://example.com']);
    $logbook = $service->submit($logbook, app(EvidenceVerifier::class));

    expect($logbook->status)->toBe('submitted')
        ->and($logbook->locked_at)->not->toBeNull();
});

it('verifies a submitted logbook', function () {
    $block     = makeBlock5();
    ['team' => $team, 'student' => $student, 'lecturer' => $lecturer] = makeTeam5($block);
    $milestone = makeMilestone5($block);

    $service = app(LogbookService::class);
    $logbook = $service->create($team, $student, $milestone, ['week' => 1, 'activity' => 'x', 'hours' => 1]);
    $service->addEvidence($logbook, ['type' => 'url', 'ref' => 'https://example.com']);
    $logbook = $service->submit($logbook, app(EvidenceVerifier::class));
    $logbook = $service->verify($logbook, $lecturer);

    expect($logbook->status)->toBe('verified')
        ->and($logbook->verified_by_id)->toBe($lecturer->id);
});

it('rejects a submitted logbook with a reason', function () {
    $block     = makeBlock5();
    ['team' => $team, 'student' => $student, 'lecturer' => $lecturer] = makeTeam5($block);
    $milestone = makeMilestone5($block);

    $service = app(LogbookService::class);
    $logbook = $service->create($team, $student, $milestone, ['week' => 1, 'activity' => 'x', 'hours' => 1]);
    $service->addEvidence($logbook, ['type' => 'url', 'ref' => 'https://example.com']);
    $logbook = $service->submit($logbook, app(EvidenceVerifier::class));
    $logbook = $service->reject($logbook, $lecturer, 'Tidak cukup detail');

    expect($logbook->status)->toBe('rejected')
        ->and($logbook->rejection_reason)->toBe('Tidak cukup detail');
});

// ─── EvidenceVerifier Tests ────────────────────────────────────────────────────

it('verifies git commit evidence when author matches git identity', function () {
    $block     = makeBlock5();
    ['team' => $team, 'student' => $student] = makeTeam5($block);
    $milestone = makeMilestone5($block);

    $repoUrl = 'https://github.com/test/repo';
    $hash    = str_repeat('b', 40);

    $repo = Repository::create(['team_id' => $team->id, 'provider' => 'github', 'url' => $repoUrl, 'default_branch' => 'main']);
    GitIdentity::create(['user_id' => $student->id, 'provider' => 'github', 'email' => $student->email]);

    $fake = makeFakeGit($repoUrl, $hash, [
        'hash'         => $hash,
        'author_email' => $student->email,
        'author_name'  => $student->name,
        'message'      => 'feat: initial commit',
        'committed_at' => Carbon::parse('2025-09-20')->toIso8601String(),
    ]);
    $this->app->bind(GitProvider::class, fn () => $fake);

    $service = app(LogbookService::class);
    $logbook = $service->create($team, $student, $milestone, ['week' => 1, 'activity' => 'x', 'hours' => 1]);
    $ev      = $service->addEvidence($logbook, ['type' => 'git_commit', 'commit_hash' => $hash, 'provider' => 'github']);

    $verifier = app(EvidenceVerifier::class);
    $ev       = $verifier->verifyGitCommit($ev, $logbook);

    expect($ev->verification_status)->toBe('verified')
        ->and($ev->checks['commit_exists'])->toBeTrue()
        ->and($ev->checks['author_match'])->toBeTrue()
        ->and($ev->checks['in_window'])->toBeTrue()
        ->and($ev->checks['duplicate'])->toBeFalse();
});

it('fails git commit verification when author email does not match', function () {
    $block     = makeBlock5();
    ['team' => $team, 'student' => $student] = makeTeam5($block);
    $milestone = makeMilestone5($block);

    $repoUrl = 'https://github.com/test/repo2';
    $hash    = str_repeat('c', 40);

    Repository::create(['team_id' => $team->id, 'provider' => 'github', 'url' => $repoUrl, 'default_branch' => 'main']);
    GitIdentity::create(['user_id' => $student->id, 'provider' => 'github', 'email' => $student->email]);

    $fake = makeFakeGit($repoUrl, $hash, [
        'hash'         => $hash,
        'author_email' => 'someone_else@example.com',
        'author_name'  => 'Other',
        'message'      => 'feat: fix',
        'committed_at' => Carbon::parse('2025-09-20')->toIso8601String(),
    ]);
    $this->app->bind(GitProvider::class, fn () => $fake);

    $service = app(LogbookService::class);
    $logbook = $service->create($team, $student, $milestone, ['week' => 1, 'activity' => 'x', 'hours' => 1]);
    $ev      = $service->addEvidence($logbook, ['type' => 'git_commit', 'commit_hash' => $hash]);

    $ev = app(EvidenceVerifier::class)->verifyGitCommit($ev, $logbook);

    expect($ev->verification_status)->toBe('failed')
        ->and($ev->checks['author_match'])->toBeFalse();
});

it('marks git commit evidence as failed when commit does not exist in provider', function () {
    $block     = makeBlock5();
    ['team' => $team, 'student' => $student] = makeTeam5($block);
    $milestone = makeMilestone5($block);

    $repoUrl = 'https://github.com/test/repo3';
    $hash    = str_repeat('d', 40);

    Repository::create(['team_id' => $team->id, 'provider' => 'github', 'url' => $repoUrl, 'default_branch' => 'main']);

    // FakeGitProvider returns null for unknown hashes
    $fake = new FakeGitProvider();
    $this->app->bind(GitProvider::class, fn () => $fake);

    $service = app(LogbookService::class);
    $logbook = $service->create($team, $student, $milestone, ['week' => 1, 'activity' => 'x', 'hours' => 1]);
    $ev      = $service->addEvidence($logbook, ['type' => 'git_commit', 'commit_hash' => $hash]);

    $ev = app(EvidenceVerifier::class)->verifyGitCommit($ev, $logbook);

    expect($ev->verification_status)->toBe('failed')
        ->and($ev->checks['commit_exists'])->toBeFalse();
});

it('detects duplicate commit hash across logbooks in the same team', function () {
    $block     = makeBlock5();
    ['team' => $team, 'student' => $student] = makeTeam5($block);
    $milestone = makeMilestone5($block);

    $repoUrl = 'https://github.com/test/repo4';
    $hash    = str_repeat('e', 40);

    Repository::create(['team_id' => $team->id, 'provider' => 'github', 'url' => $repoUrl, 'default_branch' => 'main']);
    GitIdentity::create(['user_id' => $student->id, 'provider' => 'github', 'email' => $student->email]);

    $fake = makeFakeGit($repoUrl, $hash, [
        'hash'         => $hash,
        'author_email' => $student->email,
        'author_name'  => $student->name,
        'message'      => 'duplicate',
        'committed_at' => Carbon::parse('2025-09-20')->toIso8601String(),
    ]);
    $this->app->bind(GitProvider::class, fn () => $fake);

    $service  = app(LogbookService::class);
    $verifier = app(EvidenceVerifier::class);

    // First logbook — should verify ok
    $lb1 = $service->create($team, $student, $milestone, ['week' => 1, 'activity' => 'x', 'hours' => 1]);
    $ev1 = $service->addEvidence($lb1, ['type' => 'git_commit', 'commit_hash' => $hash]);
    $service->submit($lb1, $verifier);

    // Second logbook — same commit hash → duplicate flag
    $lb2 = $service->create($team, $student, $milestone, ['week' => 2, 'activity' => 'y', 'hours' => 2]);
    $ev2 = $service->addEvidence($lb2, ['type' => 'git_commit', 'commit_hash' => $hash]);
    $ev2 = $verifier->verifyGitCommit($ev2, $lb2);

    expect($ev2->checks['duplicate'])->toBeTrue()
        ->and($ev2->verification_status)->toBe('failed');
});

it('in_window check fails when commit is outside milestone week range', function () {
    $block     = makeBlock5();
    ['team' => $team, 'student' => $student] = makeTeam5($block);
    $milestone = makeMilestone5($block); // due_date = 2025-09-22, window = 2025-09-16 .. 2025-09-22

    $repoUrl = 'https://github.com/test/repo5';
    $hash    = str_repeat('f', 40);

    Repository::create(['team_id' => $team->id, 'provider' => 'github', 'url' => $repoUrl, 'default_branch' => 'main']);
    GitIdentity::create(['user_id' => $student->id, 'provider' => 'github', 'email' => $student->email]);

    $fake = makeFakeGit($repoUrl, $hash, [
        'hash'         => $hash,
        'author_email' => $student->email,
        'author_name'  => $student->name,
        'message'      => 'old commit',
        'committed_at' => Carbon::parse('2025-08-01')->toIso8601String(), // way before window
    ]);
    $this->app->bind(GitProvider::class, fn () => $fake);

    $service = app(LogbookService::class);
    $logbook = $service->create($team, $student, $milestone, ['week' => 1, 'activity' => 'x', 'hours' => 1]);
    $ev      = $service->addEvidence($logbook, ['type' => 'git_commit', 'commit_hash' => $hash]);
    $ev      = app(EvidenceVerifier::class)->verifyGitCommit($ev, $logbook);

    expect($ev->checks['in_window'])->toBeFalse()
        ->and($ev->verification_status)->toBe('failed');
});

// ─── ConsultationService Tests ─────────────────────────────────────────────────

it('schedules a consultation', function () {
    $block     = makeBlock5();
    ['team' => $team, 'lecturer' => $lecturer] = makeTeam5($block);
    $milestone = makeMilestone5($block);

    $service      = app(ConsultationService::class);
    $consultation = $service->schedule($team, $lecturer, $milestone, [
        'scheduled_at' => now()->addDays(3),
        'topic'        => 'Review proposal',
    ]);

    expect($consultation->status)->toBe('scheduled')
        ->and($consultation->topic)->toBe('Review proposal')
        ->and($consultation->team_id)->toBe($team->id);
});

it('marks a consultation as held with notes and action items', function () {
    $block     = makeBlock5();
    ['team' => $team, 'lecturer' => $lecturer] = makeTeam5($block);
    $milestone = makeMilestone5($block);

    $service      = app(ConsultationService::class);
    $consultation = $service->schedule($team, $lecturer, $milestone, ['scheduled_at' => now()->addDay(), 'topic' => 'x']);
    $consultation = $service->markHeld($consultation, [
        'held_at'          => now(),
        'duration_minutes' => 60,
        'notes'            => 'Dibahas desain sistem.',
        'action_items'     => [['text' => 'Revisi ERD', 'done' => false]],
    ]);

    expect($consultation->status)->toBe('held')
        ->and($consultation->duration_minutes)->toBe(60)
        ->and($consultation->action_items[0]['text'])->toBe('Revisi ERD');
});

it('cancels a consultation', function () {
    $block     = makeBlock5();
    ['team' => $team, 'lecturer' => $lecturer] = makeTeam5($block);
    $milestone = makeMilestone5($block);

    $service      = app(ConsultationService::class);
    $consultation = $service->schedule($team, $lecturer, $milestone, ['scheduled_at' => now()->addDay(), 'topic' => 'y']);
    $consultation = $service->cancel($consultation);

    expect($consultation->status)->toBe('cancelled');
});
