<?php

/*
 * PRD-16 OVS-7 to OVS-10: the overview of program coordinator, kaprodi and
 * kajur, grouped by class, then block, then team.
 */

use App\Enums\BlockStatus;
use App\Enums\DeliverableStatus;
use App\Enums\GateStatus;
use App\Enums\LogbookStatus;
use App\Models;
use App\Services\OversightStats;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../Authorization/world.php';

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
    Carbon::setTestNow('2026-10-15 12:00:00'); // Thursday of the block's fourth week.
});

afterEach(fn () => Carbon::setTestNow());

/**
 * Block A is in its fourth week. Class 3A has four students: Team T (Ana and
 * Budi), Team U (Citra) and Dedi without a team. 3Z is an empty class.
 */
function overviewWorld(): object
{
    $w = authWorld();

    $w->term->update(['start_date' => '2026-09-21', 'end_date' => '2027-01-31']);
    $w->template->update(['total_weeks' => 16]);

    foreach (['student' => 'Ana Wijaya', 'mate' => 'Budi Santoso', 'otherStudent' => 'Citra Dewi', 'freeStudent' => 'Dedi Kurnia', 'outsider' => 'Eko Prasetyo'] as $key => $name) {
        $w->{$key}->update(['name' => $name]);
    }

    $w->team->update(['class_group_id' => $w->classGroup->id]);
    $w->otherTeam->update(['class_group_id' => $w->classGroup->id]);
    $w->teamB->update(['class_group_id' => $w->classGroupB->id]);

    $w->milestone->update(['is_gate' => true]);
    $w->defenseMilestone->update(['is_gate' => false]);
    $w->gate->update(['status' => GateStatus::Pending]);
    Models\MilestoneGate::factory()->create(['team_id' => $w->otherTeam->id, 'milestone_id' => $w->milestone->id, 'status' => GateStatus::Approved]);
    Models\Deliverable::factory()->create(['team_id' => $w->team->id, 'milestone_id' => $w->defenseMilestone->id, 'status' => DeliverableStatus::Accepted]);

    Models\Logbook::query()->forceDelete();
    // Week 1 starts with the term, on Monday 21 September.
    $logbook = function ($user, int $week, LogbookStatus $status) use ($w) {
        $monday = Carbon::parse('2026-09-21')->addWeeks($week - 1);
        Models\Logbook::factory()->create([
            'team_id' => $w->team->id, 'user_id' => $user->id, 'milestone_id' => $w->milestone->id,
            'week_start' => $monday->toDateString(), 'status' => $status, 'submitted_at' => $status === LogbookStatus::Draft ? null : now(),
        ])->activities()->create(['activity_date' => $monday->toDateString(), 'description' => 'SecretActivityText', 'hours' => 2]);
    };
    // Ana handed in all three ended weeks.
    $logbook($w->student, 1, LogbookStatus::Verified);
    $logbook($w->student, 2, LogbookStatus::Submitted);
    $logbook($w->student, 3, LogbookStatus::Verified);
    // Budi: a returned week, a draft, and the running week.
    $logbook($w->mate, 1, LogbookStatus::NeedsRevision);
    $logbook($w->mate, 2, LogbookStatus::Draft);
    $logbook($w->mate, 4, LogbookStatus::Submitted);

    return $w;
}

function overview($test, Models\User $user): ?array
{
    app()->forgetScopedInstances();

    return $test->actingAs($user)->get(route('dashboard'))->assertOk()->viewData('page')['props']['oversight'] ?? null;
}

/** The class nodes of the tree. */
function classNodes(array $oversight): array
{
    return collect($oversight['tree'])->flatMap(fn ($department) => $department['children'])
        ->flatMap(fn ($program) => $program['children'])
        ->flatMap(fn ($level) => $level['children'])
        ->values()->all();
}

it('shows the figures of a class, its block and its teams', function () {
    $w = overviewWorld();

    $data = json_decode(json_encode(overview($this, $w->kaprodi)), true);

    expect(array_column(classNodes($data), 'name'))->toBe(['3A', '3Z']);
    [$class, $empty] = classNodes($data);

    $figures = [
        'students' => 4, 'teams' => 2, 'studentsWithoutTeam' => 1,
        'logbookSubmitted' => 3, 'logbookExpected' => 9, 'logbookShare' => 33,
        'weeksWithoutReview' => 2,
        'deliverables' => ['submitted' => 1, 'accepted' => 1],
        'milestonesDone' => 2, 'milestonesTotal' => 4,
        'gatesPending' => 1, 'proposalsWaiting' => 1,
    ];
    expect($class['stats'])->toEqual($figures)
        ->and($class['children'])->toHaveCount(1)
        ->and($class['children'][0]['id'])->toBe($w->block->id)
        ->and($class['children'][0]['stats'])->toEqual($figures)
        ->and($empty['children'])->toBe([])
        ->and($empty['stats']['students'])->toBe(0)
        ->and($empty['stats']['logbookShare'])->toBeNull();

    [$t, $u] = $class['children'][0]['children'];

    expect($t['name'])->toBe('Team T')
        ->and($t['stats'])->toMatchArray([
            'students' => 2, 'logbookSubmitted' => 3, 'logbookExpected' => 6, 'logbookShare' => 50,
            'weeksWithoutReview' => 2, 'milestonesDone' => 1, 'milestonesTotal' => 2,
            'gatesPending' => 1, 'proposalsWaiting' => 1,
        ])
        ->and($t['behind'])->toBe(['Budi Santoso'])
        ->and($u['name'])->toBe('Team U')
        ->and($u['stats'])->toMatchArray([
            'students' => 1, 'logbookShare' => 0, 'weeksWithoutReview' => 0,
            'deliverables' => [], 'milestonesDone' => 1, 'gatesPending' => 0, 'proposalsWaiting' => 0,
        ])
        ->and($u['behind'])->toBe(['Citra Dewi']);
});

it('sends no logbook text, scores or answers', function () {
    $w = overviewWorld();
    $queries = [];
    DB::listen(function ($query) use (&$queries) {
        $queries[] = $query->sql;
    });

    $data = app(OversightStats::class)->forUser($w->kaprodi, $w->term->id);

    expect(json_encode($data))->not->toContain('SecretActivityText')
        ->not->toContain('score');

    foreach ($queries as $sql) {
        expect($sql)->not->toContain('activity')->not->toContain('rejection_reason')
            ->not->toContain('score')->not->toContain('reflection')
            ->not->toContain('select * from "logbooks"');
    }
});

it('lists outside the classes what belongs to none', function () {
    $w = overviewWorld();
    $project = Models\Project::factory()->create(['pbl_block_id' => $w->block->id]);
    Models\ProjectProposal::factory()->create(['project_id' => $project->id, 'proposer_id' => $w->lecturer->id, 'status' => 'under_review']);
    $classless = Models\Team::factory()->create(['pbl_block_id' => $w->block->id, 'class_group_id' => null, 'name' => 'Team W']);

    $data = json_decode(json_encode(overview($this, $w->coordinator)), true);

    expect($data['outsideClasses'])->toBe([[
        'id' => $w->block->id, 'name' => $w->block->name, 'proposalsWaiting' => 1,
        'teams' => [['id' => $classless->id, 'name' => 'Team W']],
    ]]);
});

it('leaves out removed teams', function () {
    $w = overviewWorld();
    $w->otherTeam->delete();

    $class = classNodes(overview($this, $w->kaprodi))[0];

    expect($class['stats']['teams'])->toBe(1)
        ->and($class['stats']['studentsWithoutTeam'])->toBe(2);
});

it('counts no week for a block that is not running yet, and at most the block length', function () {
    $w = overviewWorld();

    $w->block->update(['status' => BlockStatus::Proposal]);
    $class = classNodes(overview($this, $w->kaprodi))[0];
    expect($class['stats']['logbookExpected'])->toBe(0)
        ->and($class['stats']['logbookShare'])->toBeNull()
        ->and($class['children'][0]['children'][0]['behind'])->toBe([]);

    $w->block->update(['status' => BlockStatus::Completed]);
    $w->template->update(['total_weeks' => 2]);
    expect(classNodes(overview($this, $w->kaprodi))[0]['stats']['logbookExpected'])->toBe(6);
});

it('is limited to the study program or department of the viewer', function (string $actor, bool $own) {
    $w = overviewWorld();

    $data = overview($this, $w->{$actor});
    $sent = json_encode($data);

    expect(array_column(classNodes($data), 'name'))->toBe($own ? ['3A', '3Z'] : ['3B']);

    foreach (['Team T', 'Team U', 'Budi Santoso', 'Citra Dewi', $w->block->id, $w->classGroup->id] as $ofProgramA) {
        expect(str_contains($sent, $ofProgramA))->toBe($own, $ofProgramA);
    }
    expect(str_contains($sent, 'Team V'))->toBe(! $own);
})->with([
    'program coordinator' => ['coordinator', true],
    'kaprodi' => ['kaprodi', true],
    'kajur' => ['kajur', true],
    'other program coordinator' => ['otherCoordinator', false],
    'other kaprodi' => ['otherKaprodi', false],
    'other kajur' => ['otherKajur', false],
]);

it('is empty for a head without a study program', function () {
    $w = overviewWorld();
    $w->kaprodi->forceFill(['study_program_id' => null])->save();

    expect(overview($this, $w->kaprodi))->toEqual(['scope' => 'program', 'tree' => [], 'outsideClasses' => []]);
});

it('is not given to other roles', function (string $actor) {
    $w = overviewWorld();

    expect(overview($this, $w->{$actor}))->toBeNull();
})->with(['admin', 'lecturer', 'blockCoordinator', 'student']);

it('follows the term selected in the header', function () {
    $w = overviewWorld();
    $other = Models\AcademicTerm::factory()->create(['code' => 'OTHER', 'start_date' => '2026-02-01']);

    $this->actingAs($w->kaprodi)->post(route('semester.update'), ['term_id' => $other->id]);

    expect(overview($this, $w->kaprodi)['tree'])->toBe([]);
});

it('links only to pages the viewer may open', function (string $actor) {
    $w = overviewWorld();

    foreach (classNodes(overview($this, $w->{$actor})) as $class) {
        foreach ($class['children'] as $block) {
            $this->actingAs($w->{$actor})->get(route('blocks.show', $block['id']))->assertOk();

            foreach ($block['children'] as $team) {
                $this->actingAs($w->{$actor})->get(route('teams.show', $team['id']))->assertOk();
            }
        }
    }
})->with(['coordinator', 'kaprodi', 'kajur']);

it('does not run more queries for more teams', function () {
    $w = overviewWorld();
    $count = function () use ($w) {
        DB::flushQueryLog();
        DB::enableQueryLog();
        app(OversightStats::class)->forUser($w->kaprodi, $w->term->id);
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };
    $count(); // Loads the viewer's roles once.
    $before = $count();

    foreach (range(1, 8) as $i) {
        $student = Models\User::factory()->create();
        $student->assignRole('student');
        enroll($w->block, $student, $i % 2 ? '3A' : '3C');
        $team = Models\Team::factory()->create([
            'pbl_block_id' => $w->block->id,
            'class_group_id' => Models\ClassGroup::where('name', $i % 2 ? '3A' : '3C')->value('id'),
        ]);
        Models\TeamMember::create(['team_id' => $team->id, 'user_id' => $student->id]);
        Models\Deliverable::factory()->create(['team_id' => $team->id, 'milestone_id' => $w->milestone->id]);
    }

    expect($count())->toBe($before)->toBeLessThanOrEqual(13);
});

/** Every node equals the sum of its children, whatever its depth; head counts are of distinct students. */
function assertSumsOfChildren(array $node): void
{
    if ($node['kind'] === 'team' || $node['children'] === []) {
        return;
    }

    foreach (['teams', 'logbookSubmitted', 'logbookExpected', 'weeksWithoutReview', 'milestonesDone', 'milestonesTotal', 'gatesPending'] as $key) {
        // A block's teams are counted, not summed.
        if ($node['kind'] === 'block' && $key === 'teams') {
            continue;
        }

        expect($node['stats'][$key])->toBe(array_sum(array_column(array_column($node['children'], 'stats'), $key)), "{$node['name']} {$key}");
    }

    array_map(assertSumsOfChildren(...), $node['children']);
}

it('groups classes by department, study program and level, each the sum of its children', function () {
    $w = overviewWorld();
    $w->emptyClassGroup->update(['level' => null]);
    $second = Models\PblBlock::factory()->create([
        'study_program_id' => $w->programA->id, 'academic_term_id' => $w->term->id,
        'schedule_template_id' => $w->template->id, 'status' => BlockStatus::Active,
    ]);
    // Ana and Dedi are also in a second block, in the same class; Eka is in a class of level 2.
    enroll($second, $w->student, '3A');
    enroll($second, $w->freeStudent, '3A');
    $eka = Models\User::factory()->create();
    $eka->assignRole('student');
    enroll($second, $eka, '2A');

    $data = json_decode(json_encode(overview($this, $w->kajur)), true);

    expect($data['scope'])->toBe('department')->and($data['tree'])->toHaveCount(1);
    [$department] = $data['tree'];
    [$program] = $department['children'];

    expect($department['id'])->toBe($w->departmentA->id)
        ->and($department['name'])->toBe($w->departmentA->name)
        ->and(array_column($department['children'], 'id'))->toBe([$w->programA->id])
        ->and(array_column($program['children'], 'name'))->toBe(['Tingkat 2', 'Tingkat 3', 'No level'])
        ->and(array_column($program['children'][1]['children'], 'name'))->toBe(['3A'])
        // Ana, Budi, Citra, Dedi and Eka, although two of them are in two blocks.
        ->and($department['stats']['students'])->toBe(5)
        ->and($program['stats']['students'])->toBe(5)
        ->and($program['children'][1]['stats']['students'])->toBe(4)
        // Dedi in both blocks, Ana in the second one only, and Eka.
        ->and($department['stats']['studentsWithoutTeam'])->toBe(3);

    assertSumsOfChildren($department);
});

it('opens at the program for a coordinator and kaprodi', function (string $actor) {
    $w = overviewWorld();

    expect(overview($this, $w->{$actor})['scope'])->toBe('program');
})->with(['coordinator', 'kaprodi']);
