<?php

/*
 * LOG-37: existing logbook rows become weekly logbooks without loss. Runs on its
 * own SQLite database, because SQLite rebuilds a table to change a column and the
 * test's own transaction would hide a cascade.
 */

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

const DAILY_LOGBOOK_MIGRATION = '2027_01_01_000006';

function onRebuildDatabase(Closure $test): void
{
    $default = config('database.default');
    config(['database.connections.rebuild' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]]);
    DB::setDefaultConnection('rebuild');

    try {
        $test();
    } finally {
        DB::setDefaultConnection($default);
        DB::purge('rebuild');
    }
}

function legacyRow(string $table, array $values): string
{
    $id = (string) Str::uuid7();
    DB::table($table)->insert(['id' => $id] + $values + ['created_at' => $values['created_at'] ?? '2026-09-01 08:00:00', 'updated_at' => '2026-09-01 08:00:00']);

    return $id;
}

/** A block with a team of two students and two lecturers, as the old schema had them. */
function legacyWorld(): object
{
    $w = new stdClass;
    $user = fn (string $name) => legacyRow('users', ['name' => $name, 'email' => "{$name}@example.test", 'password' => 'x', 'auth_provider' => 'local']);
    $w->student = $user('student');
    $w->mate = $user('mate');
    $w->lecturer = $user('lecturer');
    $w->second = $user('second');

    $department = legacyRow('departments', ['code' => 'D', 'name' => 'D']);
    $program = legacyRow('study_programs', ['department_id' => $department, 'code' => 'P', 'name' => 'P']);
    // Wednesday: week 1 starts on Monday 2026-08-31.
    $term = legacyRow('academic_terms', ['code' => 'T', 'name' => 'T', 'semester_type' => 'odd', 'academic_year' => 2026, 'start_date' => '2026-09-02', 'end_date' => '2027-01-31', 'is_active' => true]);
    $template = legacyRow('schedule_templates', ['name' => 'S', 'total_weeks' => 16]);
    $block = legacyRow('pbl_blocks', ['study_program_id' => $program, 'academic_term_id' => $term, 'schedule_template_id' => $template, 'name' => 'B', 'status' => 'active']);
    $course = legacyRow('courses', ['study_program_id' => $program, 'code' => 'C', 'name' => 'C']);
    foreach ([$w->lecturer, $w->second] as $lecturer) {
        legacyRow('block_lecturers', ['pbl_block_id' => $block, 'user_id' => $lecturer, 'course_id' => $course, 'is_coordinator' => false]);
    }
    $w->team = legacyRow('teams', ['pbl_block_id' => $block, 'name' => 'T', 'slug' => 't', 'code' => 'T', 'status' => 'active', 'max_members' => 5, 'join_mode' => 'open']);
    $w->proposal = legacyRow('milestones', ['pbl_block_id' => $block, 'label' => 'Proposal', 'due_date' => '2026-09-25', 'week_offset' => 4, 'sort_order' => 1, 'status' => 'closed']);
    $w->first = legacyRow('milestones', ['pbl_block_id' => $block, 'label' => 'M1', 'due_date' => '2026-10-23', 'week_offset' => 8, 'sort_order' => 2, 'status' => 'open']);

    return $w;
}

function legacyLogbook(object $w, string $user, int $week, float $hours, string $status, array $extra = []): string
{
    $id = legacyRow('logbooks', $extra + [
        'team_id' => $w->team, 'user_id' => $user, 'milestone_id' => $w->proposal, 'week' => $week,
        'activity' => "Week {$week} at {$hours}h", 'hours' => $hours, 'status' => $status,
        'submitted_at' => $status === 'draft' ? null : '2026-09-04 16:00:00',
        'verified_at' => $status === 'verified' ? '2026-09-07 10:00:00' : null,
        'verified_by_id' => in_array($status, ['verified', 'rejected'], true) ? $w->lecturer : null,
        'rejection_reason' => $status === 'rejected' ? 'Explain the result.' : null,
        'created_at' => '2026-09-04 15:00:00',
    ]);
    legacyRow('logbook_evidences', ['logbook_id' => $id, 'type' => 'url', 'ref' => "https://example.test/{$id}", 'verification_status' => 'pending']);

    return $id;
}

function hoursPerStudent(string $table): array
{
    $query = $table === 'logbooks'
        ? DB::table('logbooks')->selectRaw('user_id, sum(hours) as total')->groupBy('user_id')
        : DB::table('logbook_activities')->join('logbooks', 'logbooks.id', '=', 'logbook_activities.logbook_id')
            ->selectRaw('logbooks.user_id, sum(logbook_activities.hours) as total')->groupBy('logbooks.user_id');

    return $query->orderBy('user_id')->get()->mapWithKeys(fn ($row) => [$row->user_id => (float) $row->total])->all();
}

it('turns every legacy row into a weekly logbook without losing hours, evidence or decisions', function () {
    onRebuildDatabase(function () {
        $files = collect(glob(database_path('migrations/*.php')))->sort()->values();
        $older = $files->filter(fn (string $file) => basename($file) < DAILY_LOGBOOK_MIGRATION)->all();
        $this->artisan('migrate', ['--database' => 'rebuild', '--path' => $older, '--realpath' => true])->assertSuccessful();

        $w = legacyWorld();
        $verified = legacyLogbook($w, $w->student, 1, 4, 'verified');
        $rejected = legacyLogbook($w, $w->student, 2, 3, 'rejected');
        $waiting = legacyLogbook($w, $w->student, 3, 2.5, 'submitted');
        $draft = legacyLogbook($w, $w->student, 6, 1, 'draft');
        // Three rows for one week are merged into one.
        legacyLogbook($w, $w->mate, 1, 2, 'draft');
        legacyLogbook($w, $w->mate, 1, 5, 'verified');
        legacyLogbook($w, $w->mate, 1, 3, 'submitted');
        $before = hoursPerStudent('logbooks');

        $this->artisan('migrate', ['--database' => 'rebuild'])->assertSuccessful();

        $week = fn (string $id) => DB::table('logbooks')->where('id', $id)->first();
        $reviews = fn (string $id) => DB::table('logbook_reviews')->where('logbook_id', $id)->get();

        expect(hoursPerStudent('logbook_activities'))->toBe($before)
            ->and(DB::table('logbook_evidences')->whereNull('logbook_activity_id')->count())->toBe(0)
            ->and(DB::table('logbook_evidences')->count())->toBe(7)
            ->and(DB::table('logbook_activities')->count())->toBe(7);

        // Week number becomes the Monday of that week of the block.
        expect($week($verified)->week_start)->toStartWith('2026-08-31')
            ->and($week($draft)->week_start)->toStartWith('2026-10-05')
            // The milestone follows the dates, whatever had been chosen.
            ->and($week($draft)->milestone_id)->toBe($w->first)
            ->and($week($verified)->status)->toBe('verified')
            ->and($week($rejected)->status)->toBe('needs_revision')
            ->and($week($waiting)->status)->toBe('submitted')
            ->and($week($draft)->status)->toBe('draft');

        expect($reviews($verified))->toHaveCount(1)
            ->and($reviews($verified)[0]->decision)->toBe('approve')
            ->and($reviews($verified)[0]->reviewer_id)->toBe($w->lecturer)
            ->and($reviews($rejected))->toHaveCount(1)
            ->and($reviews($rejected)[0]->decision)->toBe('request_revision')
            ->and($reviews($rejected)[0]->comment)->toBe('Explain the result.')
            ->and($reviews($rejected)[0]->resolved_at)->toBeNull();

        // Handed-in weeks keep a copy of what was handed in.
        expect(DB::table('logbook_submissions')->where('logbook_id', $waiting)->count())->toBe(1)
            ->and(DB::table('logbook_submissions')->where('logbook_id', $draft)->count())->toBe(0);

        // Only a week still waiting asks both lecturers; nobody is back-dated as missed.
        $expected = fn (string $id) => DB::table('logbook_review_expectations')->where('logbook_id', $id)->pluck('state', 'lecturer_id')->all();
        expect($expected($waiting))->toHaveCount(2)
            ->and(array_unique(array_values($expected($waiting))))->toBe(['pending'])
            ->and($expected($verified))->toBe([$w->lecturer => 'reviewed_on_time'])
            ->and($expected($draft))->toBe([]);

        $merged = DB::table('logbooks')->where('user_id', $w->mate)->whereNull('deleted_at')->get();
        expect($merged)->toHaveCount(1)
            ->and($merged[0]->status)->toBe('submitted')
            ->and(DB::table('logbook_activities')->where('logbook_id', $merged[0]->id)->count())->toBe(3)
            // The rows merged away stay, soft deleted, with their old values.
            ->and(DB::table('logbooks')->where('user_id', $w->mate)->whereNotNull('deleted_at')->count())->toBe(2);

        // One weekly logbook per student, team and week.
        expect(fn () => legacyLogbook($w, $w->student, 9, 1, 'draft', ['week_start' => '2026-08-31']))
            ->toThrow(Illuminate\Database\UniqueConstraintViolationException::class);
    });
});
