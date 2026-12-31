<?php

use App\Models\Deliverable;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use App\Models\PblBlock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

it('has a morph alias for every application model', function () {
    expect(Relation::requiresMorphMap())->toBeTrue();

    $models = collect(File::allFiles(app_path('Models')))
        ->map(fn ($file) => 'App\\Models\\'.Str::before($file->getRelativePathname(), '.php'))
        ->filter(fn (string $class) => is_subclass_of($class, Model::class));

    foreach ($models as $class) {
        expect((new $class)->getMorphClass())->toBe(Str::snake(class_basename($class)));
    }
});

it('stores aliases instead of class names in polymorphic columns', function () {
    Storage::fake('deliverables');

    Role::firstOrCreate(['name' => 'student', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole('student');

    $team = Team::factory()->forBlock(PblBlock::factory()->create()->id)->create();
    activity()->causedBy($user)->performedOn($team)->log('joined');

    $deliverable = Deliverable::create([
        'team_id' => $team->id, 'title' => 'Report',
        'milestone_id' => Milestone::factory()->create(['pbl_block_id' => $team->pbl_block_id])->id,
    ]);
    $deliverable->addMediaFromString('content')->usingFileName('report.txt')->toMediaCollection('deliverable_files');

    DB::table('notifications')->delete();
    $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'logbook_verified', 'data' => []]);

    expect(DB::table('model_has_roles')->value('model_type'))->toBe('user')
        ->and(DB::table('media')->value('model_type'))->toBe('deliverable')
        ->and(DB::table('activity_log')->where('description', 'joined')->value('subject_type'))->toBe('team')
        ->and(DB::table('activity_log')->where('description', 'joined')->value('causer_type'))->toBe('user')
        ->and(DB::table('notifications')->value('notifiable_type'))->toBe('user');

    foreach (Schema::getTables() as $table) {
        foreach (Schema::getColumnListing($table['name']) as $column) {
            if (! str_ends_with($column, '_type')) {
                continue;
            }

            $classNames = DB::table($table['name'])->pluck($column)->filter(fn ($value) => str_contains((string) $value, 'App\\'));
            expect($classNames)->toBeEmpty();
        }
    }
});
