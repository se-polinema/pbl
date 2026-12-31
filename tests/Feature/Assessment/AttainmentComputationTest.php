<?php

use App\Models\Assessment;
use App\Models\BlockLecturer;
use App\Models\Course;
use App\Models\Cpl;
use App\Models\CplAttainment;
use App\Models\Cpmk;
use App\Models\CpmkAttainment;
use App\Models\Deliverable;
use App\Models\PblBlock;
use App\Models\Rubric;
use App\Models\Team;
use App\Models\User;
use App\Services\GradingService;
use Database\Factories\ObeReportFactory;
use Spatie\Permission\Models\Role;

/**
 * A team, a course lecturer and a rubric with the given criteria.
 *
 * @param array<string, array{0: ?string, 1: int}> $criteria criterion id => [CPMK key, weight]
 */
function attainmentWorld(array $criteria): object
{
    Role::findOrCreate('lecturer', 'web');

    $block  = PblBlock::factory()->create();
    $course = Course::factory()->create();
    $block->courses()->attach($course);
    $team = Team::factory()->forBlock($block->id)->active()->create();
    $cpl  = Cpl::factory()->create(['study_program_id' => $block->study_program_id]);

    $cpmks = [];
    foreach (array_unique(array_filter(array_column($criteria, 0))) as $key) {
        $cpmks[$key] = Cpmk::factory()->create(['course_id' => $course->id, 'code' => $key]);
        $cpmks[$key]->cpls()->attach($cpl);
    }

    $rubric = Rubric::create([
        'course_id'    => $course->id,
        'pbl_block_id' => $block->id,
        'name'         => 'Rubric',
        'is_active'    => true,
        'definition'   => ['criteria' => collect($criteria)->map(fn (array $criterion, string $id) => [
            'id'      => $id,
            'name'    => $id,
            'cpmk_id' => $criterion[0] ? $cpmks[$criterion[0]]->id : null,
            'weight'  => $criterion[1],
        ])->values()->all()],
    ]);

    $lecturer = function () use ($block, $course) {
        $user = User::factory()->create();
        $user->assignRole('lecturer');
        BlockLecturer::create(['pbl_block_id' => $block->id, 'user_id' => $user->id, 'course_id' => $course->id]);

        return $user;
    };

    $deliverable = Deliverable::factory()->create(['team_id' => $team->id]);

    return (object) compact('block', 'team', 'deliverable', 'rubric', 'cpl', 'cpmks', 'lecturer');
}

function gradeWorld(object $world, array $scores, ?User $evaluator = null): Assessment
{
    return app(GradingService::class)->grade($world->rubric, $world->team, $evaluator ?? ($world->lecturer)(), $world->deliverable, $scores);
}

/** @return array<string, float> CPMK code => stored score */
function cpmkScoresOf(Team $team): array
{
    return $team->cpmkAttainments()->with('cpmk')->get()
        ->mapWithKeys(fn (CpmkAttainment $row) => [$row->cpmk->code => (float) $row->score])
        ->sortKeys()->all();
}

function cplScoreOf(object $world): float
{
    return (float) CplAttainment::where('team_id', $world->team->id)->where('cpl_id', $world->cpl->id)->value('score');
}

it('does not scale a CPMK fed by one criterion by that criterion weight', function () {
    $world = attainmentWorld(['c1' => ['A', 40], 'c2' => ['B', 60]]);

    gradeWorld($world, ['c1' => 4, 'c2' => 4]);

    expect(cpmkScoresOf($world->team))->toBe(['A' => 100.0, 'B' => 100.0])
        ->and(cplScoreOf($world))->toBe(100.0);
});

it('weights the criteria that share a CPMK against each other only', function () {
    $world = attainmentWorld(['c1' => ['A', 20], 'c2' => ['A', 30], 'c3' => ['B', 40], 'c4' => [null, 10]]);

    $assessment = gradeWorld($world, ['c1' => 4, 'c2' => 2, 'c3' => 3, 'c4' => 1]);

    // A: (100 * 20 + 50 * 30) / 50 = 70; B: 75; CPL: (70 + 75) / 2.
    expect(cpmkScoresOf($world->team))->toBe(['A' => 70.0, 'B' => 75.0])
        ->and(cplScoreOf($world))->toBe(72.5)
        // The total still weighs every criterion.
        ->and((float) $assessment->total_score)->toBe(67.5);
});

it('averages the assessments of several evaluators per CPMK', function () {
    $world = attainmentWorld(['c1' => ['A', 20], 'c2' => ['A', 30], 'c3' => ['B', 50]]);

    gradeWorld($world, ['c1' => 4, 'c2' => 4, 'c3' => 4]);
    gradeWorld($world, ['c1' => 4, 'c2' => 2, 'c3' => 2]);

    // A: (100 + 70) / 2; B: (100 + 50) / 2.
    expect(cpmkScoresOf($world->team))->toBe(['A' => 85.0, 'B' => 75.0])
        ->and(cplScoreOf($world))->toBe(80.0);
});

it('keeps no attainment for a CPMK whose criteria carry no weight', function () {
    $world = attainmentWorld(['c1' => ['A', 0], 'c2' => ['B', 100]]);
    CpmkAttainment::create(['team_id' => $world->team->id, 'cpmk_id' => $world->cpmks['A']->id, 'score' => 0, 'computed_at' => now()]);

    gradeWorld($world, ['c1' => 1, 'c2' => 4]);

    expect(cpmkScoresOf($world->team))->toBe(['B' => 100.0])
        ->and(cplScoreOf($world))->toBe(100.0);
});

it('recomputes stored attainments by command and leaves OBE reports to be regenerated', function () {
    $world = attainmentWorld(['c1' => ['A', 40], 'c2' => ['B', 60]]);
    gradeWorld($world, ['c1' => 4, 'c2' => 4]);
    CpmkAttainment::query()->update(['score' => 40]);
    CplAttainment::query()->update(['score' => 40]);
    $report = ObeReportFactory::new()->create(['pbl_block_id' => $world->block->id, 'cpl_summary' => []]);

    $this->artisan('attainments:recompute')
        ->expectsOutputToContain('Recomputed attainments of 1 team(s).')
        ->expectsOutputToContain($world->block->name)
        ->assertSuccessful();

    expect(cpmkScoresOf($world->team))->toBe(['A' => 100.0, 'B' => 100.0])
        ->and(cplScoreOf($world))->toBe(100.0)
        ->and($report->fresh()->cpl_summary)->toBe([]);
});
