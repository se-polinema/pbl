<?php

use App\Models\PblBlock;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

it('rewrites stored class names to aliases and restores them on rollback', function () {
    $migration = require database_path('migrations/2026_12_31_000002_rewrite_morph_types_to_aliases.php');
    $user = User::factory()->create();
    $team = Team::factory()->forBlock(PblBlock::factory()->create()->id)->create();
    $role = Role::firstOrCreate(['name' => 'student', 'guard_name' => 'web']);

    DB::table('activity_log')->delete();
    DB::table('activity_log')->insert([
        'description' => 'joined',
        'subject_type' => 'App\Models\Team', 'subject_id' => $team->id,
        'causer_type' => 'App\Models\User', 'causer_id' => $user->id,
    ]);
    DB::table('model_has_roles')->insert(['role_id' => $role->id, 'model_type' => 'App\Models\User', 'model_id' => $user->id]);
    DB::table('notifications')->insert([
        'id' => (string) Str::uuid(), 'type' => 'App\Notifications\LogbookVerified',
        'notifiable_type' => 'App\Models\User', 'notifiable_id' => $user->id, 'data' => '[]',
    ]);

    $migration->up();

    $activity = Activity::first();
    expect($activity->subject->is($team))->toBeTrue()
        ->and($activity->causer->is($user))->toBeTrue()
        ->and($user->fresh()->hasRole('student'))->toBeTrue()
        ->and($user->notifications()->first()->type)->toBe('logbook_verified');

    $migration->down();

    expect(DB::table('activity_log')->value('subject_type'))->toBe('App\Models\Team')
        ->and(DB::table('activity_log')->value('causer_type'))->toBe('App\Models\User')
        ->and(DB::table('model_has_roles')->value('model_type'))->toBe('App\Models\User')
        ->and(DB::table('notifications')->value('notifiable_type'))->toBe('App\Models\User')
        ->and(DB::table('notifications')->value('type'))->toBe('App\Notifications\LogbookVerified');
});
