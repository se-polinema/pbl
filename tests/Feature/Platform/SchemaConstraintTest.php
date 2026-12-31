<?php

use App\Models\AcademicTerm;
use App\Models\Assessment;
use App\Models\Contribution;
use App\Models\DefenseScore;
use App\Models\DeliverableVersion;
use App\Models\Logbook;
use App\Models\PblBlock;
use App\Models\PeerAssessment;
use App\Models\Repository;
use App\Models\ScheduleTemplate;
use App\Models\SelfAssessment;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** A failed statement aborts a PostgreSQL transaction, so it runs in a savepoint. */
function attempt(Closure $write): void
{
    DB::transaction($write);
}

it('does not delete PBL blocks with what they refer to', function (string $model, string $key) {
    $block = PblBlock::factory()->create();

    expect(fn () => attempt(fn () => DB::table((new $model)->getTable())->where('id', $block->{$key})->delete()))
        ->toThrow(QueryException::class)
        ->and(PblBlock::whereKey($block->id)->exists())->toBeTrue();
})->with([
    'academic term'     => [AcademicTerm::class, 'academic_term_id'],
    'study program'     => [StudyProgram::class, 'study_program_id'],
    'schedule template' => [ScheduleTemplate::class, 'schedule_template_id'],
]);

it('does not hard delete a user who has academic records', function (string $model, string $key) {
    $record = $model::factory()->create();

    expect(fn () => attempt(fn () => User::findOrFail($record->{$key})->forceDelete()))
        ->toThrow(QueryException::class)
        ->and($model::whereKey($record->id)->exists())->toBeTrue();
})->with([
    'grade given'         => [Assessment::class, 'evaluator_id'],
    'defense score given' => [DefenseScore::class, 'panelist_id'],
    'logbook'             => [Logbook::class, 'user_id'],
    'peer rating given'   => [PeerAssessment::class, 'evaluator_id'],
    'peer rating received' => [PeerAssessment::class, 'evaluatee_id'],
    'self assessment'     => [SelfAssessment::class, 'user_id'],
]);

it('keeps one contribution per member, overall and per milestone', function (bool $overall) {
    $first = Contribution::factory()->create($overall ? ['milestone_id' => null] : [
        'milestone_id' => App\Models\Milestone::factory(), 'scope' => 'per_milestone',
    ]);

    expect(fn () => attempt(fn () => $first->replicate()->save()))->toThrow(UniqueConstraintViolationException::class);
})->with(['overall' => [true], 'per milestone' => [false]]);

it('keeps one row per deliverable version', function () {
    $first = DeliverableVersion::factory()->create();

    expect(fn () => attempt(fn () => $first->replicate()->save()))->toThrow(UniqueConstraintViolationException::class);
});

it('keeps one row per team repository', function () {
    $first = Repository::factory()->create();

    expect(fn () => attempt(fn () => $first->replicate()->save()))->toThrow(UniqueConstraintViolationException::class);
});

/** PostgreSQL creates no index for a foreign key, and a partial index covers only some rows. */
it('has an index that starts with the columns of every foreign key', function () {
    $partial = DB::getDriverName() === 'pgsql'
        ? DB::table('pg_index')->join('pg_class', 'pg_class.oid', '=', 'pg_index.indexrelid')
            ->whereNotNull('indpred')->pluck('relname')->all()
        : array_column(DB::select("select name from sqlite_master where type = 'index' and sql like '% where %'"), 'name');

    $missing = [];

    foreach (Schema::getTableListing(schemaQualified: false) as $table) {
        $indexes = array_filter(Schema::getIndexes($table), fn (array $index) => ! in_array($index['name'], $partial, true));

        foreach (Schema::getForeignKeys($table) as $foreign) {
            $covered = array_filter($indexes, fn (array $index) => array_slice($index['columns'], 0, count($foreign['columns'])) === $foreign['columns']);

            if ($covered === []) {
                $missing[] = $table.'.'.implode(',', $foreign['columns']);
            }
        }
    }

    sort($missing);

    expect($missing)->toBe([]);
});

// SQLite changes a column by rebuilding the table. Inside a transaction it cannot switch foreign
// keys off, so the drop would hit the blocks. The test's own transaction would hide that.
it('keeps PBL blocks when the semester type values are renamed and restored on SQLite', function () {
    $default = config('database.default');
    config(['database.connections.rebuild' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]]);
    DB::setDefaultConnection('rebuild');

    try {
        $this->artisan('migrate', ['--database' => 'rebuild'])->assertSuccessful();
        $block     = PblBlock::factory()->create();
        $migration = require database_path('migrations/2026_12_31_000001_rename_semester_type_values.php');

        $migration->down();
        $migration->up();

        expect(PblBlock::whereKey($block->id)->exists())->toBeTrue();
    } finally {
        DB::setDefaultConnection($default);
        DB::purge('rebuild');
    }
});
