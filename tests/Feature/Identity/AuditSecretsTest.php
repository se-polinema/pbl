<?php

/* PRD-03 SEC-11 to SEC-13: no credential material outside users.password. */

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

it('keeps password hashes and tokens out of the activity log', function () {
    $user = User::factory()->create(['password' => 'secret-password-1', 'google_id' => 'google-1']);
    $user->update(['password' => 'secret-password-2', 'name' => 'Renamed']);

    $rows = DB::table('activity_log')->get()->toJson();

    expect($rows)->toContain('Renamed')
        ->not->toContain('password')->not->toContain('$2y$')->not->toContain('remember_token')->not->toContain('google-1');
});

it('purges password keys from existing activity log rows', function () {
    $hash = '$2y$04$abcdefghijklmnopqrstuv';
    $change = json_encode(['attributes' => ['password' => $hash, 'name' => 'New'], 'old' => ['password' => $hash, 'name' => 'Old']]);

    foreach (['user', 'App\\Models\\User'] as $type) {
        DB::table('activity_log')->insert(['description' => 'updated', 'subject_type' => $type, 'subject_id' => (string) Str::uuid7(), 'properties' => $change, 'attribute_changes' => $change]);
    }
    DB::table('activity_log')->insert(['description' => 'untouched', 'properties' => null, 'attribute_changes' => null]);

    (require database_path('migrations/2026_12_31_000004_purge_passwords_from_activity_log.php'))->up();

    foreach (DB::table('activity_log')->where('description', 'updated')->get() as $row) {
        foreach ([$row->properties, $row->attribute_changes] as $column) {
            expect(json_decode($column, true))->toBe(['attributes' => ['name' => 'New'], 'old' => ['name' => 'Old']]);
        }
    }
    expect(DB::table('activity_log')->count())->toBe(3);
});

it('never logs a sensitive attribute on any model', function () {
    $checked = 0;

    foreach (glob(app_path('Models/*.php')) as $file) {
        $class = 'App\\Models\\'.Str::before(basename($file), '.php');

        if (! is_subclass_of($class, Model::class) || ! in_array(LogsActivity::class, class_uses_recursive($class), true)) {
            continue;
        }

        $model = new $class;
        $options = $model->getActivitylogOptions();
        $logged = [...$options->logAttributes, ...($options->logFillable ? $model->getFillable() : [])];

        expect($options->logUnguarded)->toBeFalse($class)
            ->and($logged)->not->toContain('*', $class)
            ->and(array_values(array_intersect(array_diff($logged, $options->logExceptAttributes), ['password', 'token', 'token_encrypted', 'secret', 'remember_token'])))->toBe([], $class);

        $checked++;
    }

    expect($checked)->toBeGreaterThanOrEqual(3);
});
