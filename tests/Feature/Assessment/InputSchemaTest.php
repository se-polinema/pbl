<?php

use App\Models\Assessment;
use App\Models\Cpmk;
use App\Models\ExpoFeedback;
use App\Models\PeerAssessment;
use App\Models\Rubric;

require_once __DIR__.'/../Authorization/world.php';

function criterion(array $overrides = []): array
{
    return $overrides + [
        'id' => 'c1', 'name' => 'Analysis', 'weight' => 100,
        'levels' => [['score' => 4, 'label' => 'Good', 'description' => 'All of it']],
    ];
}

it('accepts a well formed rubric definition', function () {
    $w    = authWorld();
    $cpmk = Cpmk::factory()->create(['course_id' => $w->course->id]);

    $definition = ['criteria' => [criterion(['cpmk_id' => $cpmk->id, 'weight' => 40]), criterion(['id' => 'c2', 'weight' => 60])]];

    $this->actingAs($w->lecturer)->put(route('rubrics.update', $w->rubric), ['definition' => $definition])
        ->assertSessionHasNoErrors();

    expect($w->rubric->fresh()->definition)->toEqual($definition);
});

it('rejects a malformed rubric definition', function (Closure $definition, string $error) {
    $w      = authWorld();
    $before = $w->rubric->definition;

    $this->actingAs($w->lecturer)->put(route('rubrics.update', $w->rubric), ['definition' => $definition($w)])
        ->assertSessionHasErrors($error);

    expect($w->rubric->fresh()->definition)->toBe($before);
})->with([
    'no criteria'      => [fn () => ['other' => 1], 'definition'],
    'extra key'        => [fn () => ['criteria' => [criterion()], 'x' => 1], 'definition'],
    'extra field'      => [fn () => ['criteria' => [criterion(['x' => 1])]], 'definition.criteria.0'],
    'no id'            => [fn () => ['criteria' => [criterion(['id' => ''])]], 'definition.criteria.0.id'],
    'duplicate id'     => [fn () => ['criteria' => [criterion(['weight' => 50]), criterion(['weight' => 50])]], 'definition.criteria.0.id'],
    'negative weight'  => [fn () => ['criteria' => [criterion(['weight' => -1])]], 'definition.criteria.0.weight'],
    'weights not 100'  => [fn () => ['criteria' => [criterion(['weight' => 40])]], 'definition.criteria'],
    'foreign cpmk'     => [fn ($w) => ['criteria' => [criterion(['cpmk_id' => Cpmk::factory()->create(['course_id' => $w->course2->id])->id])]], 'definition.criteria.0.cpmk_id'],
    'level out of range' => [fn () => ['criteria' => [criterion(['levels' => [['score' => 5, 'label' => 'x']]])]], 'definition.criteria.0.levels.0.score'],
    'too many criteria' => [fn () => ['criteria' => array_map(fn ($i) => criterion(['id' => "c{$i}", 'weight' => 0]), range(1, 31))], 'definition.criteria'],
]);

it('applies the rubric schema when a rubric is created', function () {
    $w = authWorld();

    $this->actingAs($w->lecturer2)->post(route('rubrics.store', $w->block), [
        'course_id' => $w->course2->id, 'name' => 'r', 'definition' => ['criteria' => [criterion(['weight' => 10])]],
    ])->assertSessionHasErrors('definition.criteria');

    expect(Rubric::where('course_id', $w->course2->id)->exists())->toBeFalse();
});

it('rejects scores outside the rubric or out of range', function (array $scores, string $error) {
    $w = authWorld();

    $this->actingAs($w->lecturer)->post(route('assessments.store', $w->team), [
        'rubric_id' => $w->rubric->id, 'deliverable_id' => $w->deliverable->id, 'scores' => $scores,
    ])->assertSessionHasErrors($error);

    expect(Assessment::count())->toBe(0);
})->with([
    'too high'  => [['c1' => 5], 'scores.c1'],
    'too low'   => [['c1' => 0], 'scores.c1'],
    'not whole' => [['c1' => 2.5], 'scores.c1'],
    'unknown'   => [['zz' => 3], 'scores'],
    'empty'     => [[], 'scores'],
]);

it('rejects oversized or nested expo responses', function (array $responses) {
    $w = authWorld();

    $this->actingAs($w->coordinator)->post(route('expo.industry-feedback', $w->team), [
        'organization' => 'PT', 'rating' => 4, 'responses' => $responses,
    ])->assertSessionHasErrors();

    expect(ExpoFeedback::count())->toBe(0);
})->with([
    'too many'  => [array_fill_keys(array_map(fn ($i) => "q{$i}", range(1, 21)), 'a')],
    'too long'  => [['q1' => str_repeat('a', 1001)]],
    'nested'    => [['q1' => ['a' => 'b']]],
    'bad key'   => [['Not A Key' => 'a']],
]);

it('stores expo responses that match the schema', function () {
    $w         = authWorld();
    $responses = ['would_hire' => true, 'strength' => 'clear demo', 'score' => 4];

    $this->actingAs($w->coordinator)->post(route('expo.industry-feedback', $w->team), [
        'organization' => 'PT', 'rating' => 4, 'responses' => $responses,
    ])->assertSessionHasNoErrors();

    expect(ExpoFeedback::sole()->responses)->toEqual($responses);
});

it('drops response keys that the form does not have', function () {
    $w = authWorld();

    $this->actingAs($w->student)->post(route('peer-assessments.store', [$w->team, $w->milestone]), [
        'evaluatee_id' => $w->mate->id,
        'responses' => ['contribution' => 3, 'communication' => 3, 'quality' => 3, 'smuggled' => str_repeat('a', 10)],
    ])->assertSessionHasNoErrors();

    expect(PeerAssessment::sole()->responses)->not->toHaveKey('smuggled');
});
