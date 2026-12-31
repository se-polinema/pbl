<?php

use App\Contracts\OriginalityProvider;
use App\Enums\DefenseStatus;
use App\Enums\DefenseVerdict;
use App\Enums\ExpoFeedbackType;
use App\Enums\MilestoneStatus;
use App\Enums\OriginalityStatus;
use App\Enums\ProjectSharingMode;
use App\Enums\ProjectStatus;
use App\Enums\TeamRole;
use App\Models\BlockLecturer;
use App\Models\Course;
use App\Models\Defense;
use App\Models\DefenseScore;
use App\Models\ExpoFeedback;
use App\Models\Milestone;
use App\Models\OriginalityCheck;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\DefenseService;
use App\Services\ExpoService;
use App\Services\Originality\FakeOriginalityProvider;
use App\Services\OriginalityService;
use Spatie\Permission\Models\Role;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    foreach (['student', 'lecturer', 'program_coordinator', 'kaprodi', 'kajur'] as $r) {
        Role::firstOrCreate(['name' => $r, 'guard_name' => 'web']);
    }
});

function makeDefenseBlock(): array
{
    $dept     = \App\Models\Department::factory()->create();
    $program  = \App\Models\StudyProgram::factory()->create(['department_id' => $dept->id]);
    $term     = \App\Models\AcademicTerm::factory()->create();
    $template = \App\Models\ScheduleTemplate::factory()->create(['total_weeks' => 16]);
    $block    = \App\Models\PblBlock::factory()->create([
        'study_program_id'     => $program->id,
        'academic_term_id'     => $term->id,
        'schedule_template_id' => $template->id,
    ]);
    $milestone = Milestone::factory()->create([
        'pbl_block_id' => $block->id,
        'label'        => 'Defense M3',
        'week_offset'  => 16,
        'sort_order'   => 4,
        'is_gate'      => true,
        'is_defense'   => true,
        'weight'       => 40,
        'status'       => MilestoneStatus::Open,
        'due_date'     => '2026-01-31',
    ]);
    $project = \App\Models\Project::factory()->create([
        'pbl_block_id' => $block->id,
        'status'       => ProjectStatus::Approved,
        'sharing_mode' => ProjectSharingMode::Exclusive,
    ]);
    $team = Team::factory()->create([
        'pbl_block_id' => $block->id,
        'project_id'   => $project->id,
        'max_members'  => 5,
    ]);
    $student  = User::factory()->create();
    $student->assignRole('student');
    $lecturer = User::factory()->create();
    $lecturer->assignRole('lecturer');
    TeamMember::create(['team_id' => $team->id, 'user_id' => $student->id, 'role' => TeamRole::Leader, 'joined_at' => now()]);

    return compact('block', 'team', 'milestone', 'student', 'lecturer');
}

it('schedules a defense for a team', function () {
    ['team' => $team, 'milestone' => $milestone] = makeDefenseBlock();
    $svc = app(DefenseService::class);

    $defense = $svc->schedule($team, $milestone, [
        'scheduled_at'     => '2026-01-20 09:00:00',
        'location'         => 'Ruang Sidang A',
        'duration_minutes' => 90,
        'panel_user_ids'   => [],
    ]);

    expect($defense)->toBeInstanceOf(Defense::class)
        ->and($defense->team_id)->toBe($team->id)
        ->and($defense->location)->toBe('Ruang Sidang A');
});

it('rejects scheduling for a non-defense milestone', function () {
    ['team' => $team] = makeDefenseBlock();

    $nonDefense = Milestone::factory()->create([
        'pbl_block_id' => $team->pbl_block_id,
        'is_defense'   => false,
        'due_date'     => '2025-10-31',
    ]);

    expect(fn () => app(DefenseService::class)->schedule($team, $nonDefense, [
        'scheduled_at' => '2026-01-20 09:00:00',
    ]))->toThrow(\DomainException::class);
});

it('updates existing defense on re-schedule', function () {
    ['team' => $team, 'milestone' => $milestone] = makeDefenseBlock();
    $svc = app(DefenseService::class);

    $svc->schedule($team, $milestone, ['scheduled_at' => '2026-01-20 09:00:00', 'location' => 'A']);
    $d2 = $svc->schedule($team, $milestone, ['scheduled_at' => '2026-01-21 10:00:00', 'location' => 'B']);

    expect(Defense::count())->toBe(1)
        ->and($d2->location)->toBe('B');
});

it('panelist can submit score for a defense', function () {
    ['team' => $team, 'milestone' => $milestone, 'lecturer' => $lecturer] = makeDefenseBlock();
    $svc = app(DefenseService::class);

    $defense = $svc->schedule($team, $milestone, ['scheduled_at' => '2026-01-20 09:00:00']);
    $score   = $svc->submitScore($defense, $lecturer, [
        'presentation' => 4,
        'q_and_a'      => 3,
        'innovation'   => 4,
        'impact'       => 3,
    ], 'Great project!');

    expect($score)->toBeInstanceOf(DefenseScore::class)
        ->and($score->panelist_id)->toBe($lecturer->id)
        ->and((float) $score->total_score)->toBeGreaterThan(0);
});

it('rejects panel score with value outside 1-4', function () {
    ['team' => $team, 'milestone' => $milestone, 'lecturer' => $lecturer] = makeDefenseBlock();
    $svc     = app(DefenseService::class);
    $defense = $svc->schedule($team, $milestone, ['scheduled_at' => '2026-01-20 09:00:00']);

    expect(fn () => $svc->submitScore($defense, $lecturer, [
        'presentation' => 5,
        'q_and_a'      => 3,
        'innovation'   => 3,
        'impact'       => 3,
    ]))->toThrow(\DomainException::class);
});

it('compute_score maps all-4 to 100 and all-1 to 25', function () {
    $svc = app(DefenseService::class);

    $max = $svc->computeScore(['presentation' => 4, 'q_and_a' => 4, 'innovation' => 4, 'impact' => 4]);
    $min = $svc->computeScore(['presentation' => 1, 'q_and_a' => 1, 'innovation' => 1, 'impact' => 1]);

    expect($max)->toBe(100.0)
        ->and($min)->toBe(25.0);
});

it('sets verdict after panel scoring', function () {
    ['team' => $team, 'milestone' => $milestone, 'lecturer' => $lecturer] = makeDefenseBlock();
    $svc = app(DefenseService::class);

    $defense = $svc->schedule($team, $milestone, ['scheduled_at' => '2026-01-20 09:00:00']);
    $svc->submitScore($defense, $lecturer, [
        'presentation' => 4, 'q_and_a' => 4, 'innovation' => 4, 'impact' => 4,
    ]);
    $defense = $svc->setVerdict($defense, DefenseVerdict::Pass, 'Excellent work.');

    expect($defense->verdict)->toBe(DefenseVerdict::Pass)
        ->and($defense->status)->toBe(DefenseStatus::Completed);
});

it('rejects verdict without any panel scores', function () {
    ['team' => $team, 'milestone' => $milestone] = makeDefenseBlock();
    $svc     = app(DefenseService::class);
    $defense = $svc->schedule($team, $milestone, ['scheduled_at' => '2026-01-20 09:00:00']);

    expect(fn () => $svc->setVerdict($defense, DefenseVerdict::Pass))->toThrow(\DomainException::class);
});

it('rejects invalid verdict value', function () {
    ['team' => $team, 'milestone' => $milestone, 'lecturer' => $lecturer] = makeDefenseBlock();
    BlockLecturer::create(['pbl_block_id' => $team->pbl_block_id, 'user_id' => $lecturer->id, 'course_id' => Course::factory()->create()->id, 'is_coordinator' => true]);
    $svc     = app(DefenseService::class);
    $defense = $svc->schedule($team, $milestone, ['scheduled_at' => '2026-01-20 09:00:00']);
    $svc->submitScore($defense, $lecturer, ['presentation' => 3, 'q_and_a' => 3, 'innovation' => 3, 'impact' => 3]);

    $this->actingAs($lecturer)
        ->post(route('defense.verdict', $defense), ['verdict' => 'maybe'])
        ->assertSessionHasErrors('verdict');

    expect($defense->fresh()->verdict)->toBeNull();
});

it('updates existing panel score on re-submission', function () {
    ['team' => $team, 'milestone' => $milestone, 'lecturer' => $lecturer] = makeDefenseBlock();
    $svc     = app(DefenseService::class);
    $defense = $svc->schedule($team, $milestone, ['scheduled_at' => '2026-01-20 09:00:00']);

    $svc->submitScore($defense, $lecturer, ['presentation' => 2, 'q_and_a' => 2, 'innovation' => 2, 'impact' => 2]);
    $s2 = $svc->submitScore($defense, $lecturer, ['presentation' => 4, 'q_and_a' => 4, 'innovation' => 4, 'impact' => 4]);

    expect(DefenseScore::count())->toBe(1)
        ->and($s2->scores['presentation'])->toBe(4);
});

it('submits visitor expo feedback', function () {
    ['team' => $team] = makeDefenseBlock();
    $svc = app(ExpoService::class);

    $fb = $svc->submitVisitorFeedback($team, [
        'visitor_name' => 'Budi',
        'organization' => 'PT Test',
        'rating'       => 5,
        'comment'      => 'Very impressive!',
    ]);

    expect($fb)->toBeInstanceOf(ExpoFeedback::class)
        ->and($fb->type)->toBe(ExpoFeedbackType::Visitor)
        ->and($fb->rating)->toBe(5);
});

it('rejects expo feedback with rating outside 1-5', function () {
    ['team' => $team] = makeDefenseBlock();
    expect(fn () => app(ExpoService::class)->submitVisitorFeedback($team, ['rating' => 6]))
        ->toThrow(\DomainException::class);
});

it('submits industry feedback with required organization', function () {
    ['team' => $team] = makeDefenseBlock();
    $svc = app(ExpoService::class);

    $fb = $svc->submitIndustryFeedback($team, [
        'contact_name' => 'Siti',
        'organization' => 'PT Industry',
        'rating'       => 4,
        'comment'      => 'Good potential.',
    ]);

    expect($fb->type)->toBe(ExpoFeedbackType::Industry)
        ->and($fb->organization)->toBe('PT Industry');
});

it('requires organization for industry feedback', function () {
    ['team' => $team] = makeDefenseBlock();
    expect(fn () => app(ExpoService::class)->submitIndustryFeedback($team, ['rating' => 4]))
        ->toThrow(\DomainException::class);
});

it('average_rating computes correctly across feedbacks', function () {
    ['team' => $team] = makeDefenseBlock();
    $svc = app(ExpoService::class);

    $svc->submitVisitorFeedback($team, ['rating' => 4, 'comment' => 'Good']);
    $svc->submitVisitorFeedback($team, ['rating' => 2, 'comment' => 'OK']);

    expect($svc->averageRating($team))->toBe(3.0);
});

it('originality check is submitted via fake provider', function () {
    ['team' => $team] = makeDefenseBlock();

    $fake = new FakeOriginalityProvider();
    $this->app->bind(OriginalityProvider::class, fn () => $fake);

    $svc   = app(OriginalityService::class);
    $check = $svc->submitCheck($team);

    expect($check)->toBeInstanceOf(OriginalityCheck::class)
        ->and($check->status)->toBe(OriginalityStatus::Processing);
});

it('originality check can be polled to completed', function () {
    ['team' => $team] = makeDefenseBlock();

    $fake = (new FakeOriginalityProvider())->withScore(8.5);
    $this->app->bind(OriginalityProvider::class, fn () => $fake);

    $svc   = app(OriginalityService::class);
    $check = $svc->submitCheck($team);
    $check = $svc->pollCheck($check);

    expect($check->status)->toBe(OriginalityStatus::Completed)
        ->and((float) $check->score)->toBe(8.5);
});
