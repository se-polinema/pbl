<?php

/* The bulk demo data: two programs, 24 classes of five teams each (config demo.bulk). */

use App\Models;
use App\Services\OversightStats;
use App\Services\ReviewQueue;
use Database\Seeders\Demo\DemoWorld;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/** Teams of the hand-written scenario, some deliberately incomplete. */
const SCENARIO_TEAMS = [
    'Tim Merapi', 'Tim Bromo', 'Tim Semeru', 'Tim Rinjani', 'Tim Garuda', 'Tim Elang', 'Tim Rajawali',
    'Tim Cendrawasih', 'Tim Melati', 'Tim Kenanga', 'Tim Anggrek', 'Tim Flamboyan', 'Tim Teratai',
    // The finished teams of roster management (RosterDemoSeeder).
    'Tim Lawu', 'Tim Kelud', 'Tim Sindoro', 'Tim Sumbing',
];

it('seeds two programs of full classes that each head can oversee', function () {
    Storage::fake('public');
    Storage::fake('deliverables');
    Http::preventStrayRequests();
    config(['demo.bulk' => true]);
    $this->seed();

    $account = fn (string $key) => Models\User::where('email', DemoWorld::email($key))->firstOrFail();
    $ti      = Models\StudyProgram::where('code', 'TI')->firstOrFail();
    $sib     = Models\StudyProgram::where('code', 'SIB')->firstOrFail();

    // Accounts and their scope.
    expect(Models\User::role('kajur')->count())->toBe(1)
        ->and(Models\User::role('kaprodi')->count())->toBe(2)
        ->and(Models\User::role('program_coordinator')->count())->toBe(2)
        ->and($account('kajur')->department_id)->toBe($ti->department_id)
        ->and($account('kaprodi')->study_program_id)->toBe($ti->id)
        ->and($account('coordinator')->study_program_id)->toBe($ti->id)
        ->and($account('kaprodi.sib')->study_program_id)->toBe($sib->id)
        ->and($account('coordinator.sib')->study_program_id)->toBe($sib->id);

    foreach (['lecturer1', 'lecturer2', 'lecturer3', 'lecturer4'] as $lecturer) {
        $programs = Models\PblBlock::whereIn('id', Models\BlockLecturer::where('user_id', $account($lecturer)->id)->pluck('pbl_block_id'))
            ->distinct()->pluck('study_program_id');

        expect($programs)->toContain($ti->id, $sib->id);
    }

    // Classes of the current term.
    $term = Models\AcademicTerm::where('is_active', true)->firstOrFail();
    $expected = [
        ...array_merge(...array_map(fn ($year) => array_map(fn ($letter) => "TI-{$year}{$letter}", range('A', 'I')), [2, 3])),
        ...array_merge(...array_map(fn ($year) => array_map(fn ($letter) => "SIB-{$year}{$letter}", range('A', 'C')), [2, 3])),
    ];
    $classes = Models\ClassGroup::where('academic_term_id', $term->id)->get();
    expect($classes->pluck('name')->all())->toEqualCanonicalizing($expected);

    // International classes have a block to themselves.
    foreach (['TI-2I', 'TI-3I'] as $name) {
        $block = Models\Enrollment::where('class_group_id', $classes->firstWhere('name', $name)->id)->value('pbl_block_id');

        expect(Models\Enrollment::where('pbl_block_id', $block)->distinct()->count('class_group_id'))
            ->toBe($name === 'TI-2I' ? 1 : 2, $name); // TI-3I's block also has the refused other-class student
    }

    // Teams: five a class, within one class, one a student per block.
    foreach ($classes as $class) {
        expect(Models\Team::where('class_group_id', $class->id)->count())->toBe(5, $class->name);
    }

    $enrollments = Models\Enrollment::all()->keyBy(fn ($e) => "{$e->pbl_block_id}:{$e->user_id}");
    $seen = [];
    foreach (Models\Team::with('members')->get() as $team) {
        expect($team->class_group_id)->not->toBeNull($team->name);

        foreach ($team->members as $member) {
            $key = "{$team->pbl_block_id}:{$member->user_id}";
            expect($enrollments[$key]->class_group_id ?? null)->toBe($team->class_group_id, $team->name)
                ->and(isset($seen[$key]))->toBeFalse("{$team->name}: second team in the block");
            $seen[$key] = true;
        }

        if (! in_array($team->name, SCENARIO_TEAMS, true)) {
            expect($team->members->count())->toBeBetween(4, 5)
                ->and($team->members->where('role', App\Enums\TeamRole::Leader))->toHaveCount(1)
                ->and($team->project_id)->not->toBeNull($team->name)
                ->and($team->status)->toBe(App\Enums\TeamStatus::Active);
        }
    }

    // Each head sees their own program; the kajur sees both.
    // The class nodes of the tree, each with the code of its program.
    $codes = Models\StudyProgram::pluck('code', 'id');
    $overview = fn (string $key) => collect(app(OversightStats::class)->forUser($account($key), $term->id)['tree'])
        ->flatMap(fn ($department) => $department['children'])
        ->flatMap(fn ($program) => collect($program['children'])
            ->flatMap(fn ($level) => $level['children'])
            ->map(fn ($class) => $class + ['program' => $codes[$program['id']]]));

    foreach (['kaprodi' => ['TI', 18], 'coordinator' => ['TI', 18], 'kaprodi.sib' => ['SIB', 6], 'coordinator.sib' => ['SIB', 6]] as $key => [$program, $count]) {
        expect($overview($key))->toHaveCount($count, $key)
            ->and($overview($key)->pluck('program')->unique()->all())->toBe([$program], $key);
    }

    // The overview shows varied figures in both programs.
    $all = $overview('kajur');
    expect($all)->toHaveCount(24);

    foreach (['TI', 'SIB'] as $program) {
        $teams = $all->where('program', $program)->flatMap(fn ($class) => $class['children'])->flatMap(fn ($block) => $block['children']);
        $counting = $teams->filter(fn ($team) => $team['stats']['logbookExpected'] > 0);

        expect($counting->filter(fn ($team) => $team['behind'] === []))->not->toBeEmpty("{$program}: none on track")
            ->and($counting->filter(fn ($team) => $team['behind'] !== []))->not->toBeEmpty("{$program}: none behind")
            ->and($counting->sum('stats.weeksWithoutReview'))->toBeGreaterThan(0)
            ->and($counting->pluck('stats.logbookShare')->unique()->count())->toBeGreaterThan(3)
            ->and($teams->pluck('stats.milestonesDone')->unique()->count())->toBeGreaterThan(2)
            ->and($teams->sum('stats.gatesPending'))->toBeGreaterThan(0);
    }

    // Lecturers review different classes of both programs; some keep all classes.
    $chosen = fn (string $key) => $account($key)->id;
    $classesOf = fn (string $key) => Models\BlockLecturer::with('classGroups')->where('user_id', $chosen($key))->get()
        ->flatMap->classGroups->pluck('name')->unique()->sort()->values();

    foreach (['lecturer2', 'lecturer3', 'lecturer4'] as $key) {
        expect($classesOf($key)->filter(fn ($name) => str_starts_with($name, 'TI-')))->not->toBeEmpty($key)
            ->and($classesOf($key)->filter(fn ($name) => str_starts_with($name, 'SIB-')))->not->toBeEmpty($key);
    }
    expect($classesOf('lecturer2'))->not->toEqual($classesOf('lecturer3'))
        ->and($classesOf('lecturer5'))->toBeEmpty();

    $queues = [];
    foreach (range(1, 5) as $number) {
        app()->forgetScopedInstances();
        $queues[$number] = app(ReviewQueue::class)->counts($account("lecturer{$number}"));

        expect($queues[$number]['logbooks'])->toBeGreaterThan(0, "lecturer{$number}")
            ->and($queues[$number]['deliverables'])->toBeGreaterThan(0, "lecturer{$number}")
            ->and($queues[$number]['gates'])->toBeGreaterThan(0, "lecturer{$number}");
    }
    expect($queues[2]['total'])->toBeLessThan($queues[1]['total']);

    // Nobody in the seeded history decided work outside their classes.
    $scope = app(App\Support\Access\Scope::class);
    $decided = Models\Logbook::whereNotNull('verified_by_id')->with('team.block', 'verifiedBy')->get()
        ->map(fn ($logbook) => [$logbook->verifiedBy, $logbook->team])
        ->concat(Models\Assessment::with('team.block', 'evaluator')->get()->map(fn ($a) => [$a->evaluator, $a->team]))
        ->unique(fn (array $pair) => $pair[0]->id.$pair[1]->id);

    foreach ($decided as [$lecturer, $team]) {
        expect($scope->teachesTeam($lecturer, $team))->toBeTrue("{$lecturer->email} on {$team->name}");
    }

    // A closed milestone leaves no team unapproved.
    foreach (Models\Milestone::where('status', App\Enums\MilestoneStatus::Closed)->get() as $milestone) {
        expect(Models\MilestoneGate::where('milestone_id', $milestone->id)->where('status', App\Enums\GateStatus::Approved)->count())
            ->toBe(Models\Team::where('pbl_block_id', $milestone->pbl_block_id)->count(), "{$milestone->pblBlock->name} {$milestone->label}");
    }
});
