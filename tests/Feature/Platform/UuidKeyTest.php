<?php

/* Primary keys are UUIDv7, so that no id in a URL can be guessed from another. */

use App\Models\Deliverable;
use App\Models\Milestone;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/** Tables of the framework and packages that nothing addresses by id. */
const INTEGER_KEY_TABLES = ['roles', 'permissions', 'role_has_permissions', 'jobs', 'job_batches', 'failed_jobs', 'cache', 'cache_locks', 'migrations'];

/** Integer columns allowed in tables that otherwise hold UUIDs. */
const INTEGER_KEY_COLUMNS = [
    'activity_log'          => ['id'],
    'media'                 => ['id'],
    'model_has_roles'       => ['role_id'],
    'model_has_permissions' => ['permission_id'],
];

function uuidAdmin(): User
{
    Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

    return tap(User::factory()->create())->assignRole('admin');
}

it('has no integer primary or foreign key in a domain table', function () {
    $checked = 0;

    foreach (Schema::getTables() as $table) {
        $name = $table['name'];

        if (in_array($name, INTEGER_KEY_TABLES, true) || str_starts_with($name, 'sqlite_')) {
            continue;
        }

        $foreign = collect(Schema::getForeignKeys($name))->pluck('columns')->flatten()->all();

        foreach (Schema::getColumns($name) as $column) {
            $isKey = $column['name'] === 'id' || str_ends_with($column['name'], '_id') || in_array($column['name'], $foreign, true);

            if (! $isKey || in_array($column['name'], INTEGER_KEY_COLUMNS[$name] ?? [], true)) {
                continue;
            }

            expect($column['type_name'])->not->toContain('int', "{$name}.{$column['name']}");
            $checked++;
        }
    }

    expect($checked)->toBeGreaterThan(100);
});

it('gives new records a version 7 UUID, pivot rows included', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();
    $team->users()->attach($user, ['role' => 'member']);

    foreach ([$team->id, $user->id, DB::table('team_members')->value('id')] as $id) {
        expect(Str::isUuid($id, 7))->toBeTrue();
    }
});

it('answers 404 to a numeric or unknown id in a URL', function (string $path) {
    $team = Team::factory()->create();
    $deliverable = Deliverable::factory()->create(['team_id' => $team->id]);

    foreach (['1', (string) Str::uuid7()] as $id) {
        $url = strtr($path, ['{id}' => $id, '{team}' => $team->id, '{deliverable}' => $deliverable->id]);

        $this->actingAs(uuidAdmin())->get($url)->assertNotFound();
    }
})->with([
    '/blocks/{id}',
    '/projects/{id}',
    '/teams/{id}',
    '/teams/{id}/logbooks',
    '/milestones/{id}',
    '/deliverables/{id}',
    '/deliverables/{deliverable}/files/{id}',
    '/rubrics/{id}',
    '/teams/{team}/milestones/{id}/defense',
    '/analytics/blocks/{id}',
    '/teams/create?block_id={id}',
    '/projects/create?block_id={id}',
    '/teams/{team}/tasks?milestone_id={id}',
]);

it('answers 404 to a numeric or unknown notification id', function () {
    $user = uuidAdmin();

    foreach (['1', (string) Str::uuid7()] as $id) {
        $this->actingAs($user)->post("/notifications/{$id}/read")->assertNotFound();
    }
});

it('rejects a numeric id in a request body as invalid, without querying for it', function (string $route, array $data, string $field) {
    $this->actingAs(uuidAdmin())->post(route($route), $data)->assertSessionHasErrors($field);
})->with([
    'semester switch' => ['semester.update', ['term_id' => 1], 'term_id'],
    'new team'        => ['teams.store', ['block_id' => 1, 'project_id' => 1, 'name' => 'x', 'join_mode' => 'open'], 'block_id'],
    'new project'     => ['projects.store', ['pbl_block_id' => 1], 'pbl_block_id'],
    'new block'       => ['blocks.store', ['study_program_id' => 1, 'course_ids' => [1]], 'course_ids.0'],
]);

it('stores and serves media under its UUID, never its sequential id', function () {
    Storage::fake('deliverables');

    $deliverable = Deliverable::factory()->create(['milestone_id' => Milestone::factory()->create()->id]);
    $media = $deliverable->addMediaFromString('report')->usingFileName('report.txt')->toMediaCollection('deliverable_files');

    expect($media->id)->toBeInt()
        ->and($media->getPathRelativeToRoot())->toBe("{$media->uuid}/report.txt")
        ->and($media->getUrl())->toEndWith("/{$media->uuid}/report.txt")
        ->and(route('deliverables.files.show', [$deliverable, $media->uuid]))->toEndWith("/deliverables/{$deliverable->id}/files/{$media->uuid}");

    Storage::disk('deliverables')->assertExists("{$media->uuid}/report.txt");

    $this->actingAs(uuidAdmin())->get(route('deliverables.files.show', [$deliverable, $media->uuid]))->assertOk();
    $this->actingAs(uuidAdmin())->get("/deliverables/{$deliverable->id}/files/{$media->id}")->assertNotFound();
});
