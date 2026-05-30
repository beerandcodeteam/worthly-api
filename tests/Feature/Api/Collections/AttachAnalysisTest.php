<?php

use App\Models\Analysis;
use App\Models\Collection;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\postJson;

it('links an analysis to a collection', function () {
    $user = User::factory()->create();
    $collection = Collection::factory()->for($user)->create();
    $analysis = Analysis::factory()->for($user)->create();

    Sanctum::actingAs($user);

    $response = postJson(route('collections.analyses.attach', [
        'collection' => $collection->id,
        'analysis' => $analysis->id,
    ]));

    $response->assertOk();
    $response->assertJsonPath('data.analyses_count', 1);

    $this->assertDatabaseHas('analysis_collection', [
        'collection_id' => $collection->id,
        'analysis_id' => $analysis->id,
    ]);
    expect($collection->analyses()->count())->toBe(1);
});

it('is idempotent on repeated attach', function () {
    $user = User::factory()->create();
    $collection = Collection::factory()->for($user)->create();
    $analysis = Analysis::factory()->for($user)->create();

    Sanctum::actingAs($user);

    postJson(route('collections.analyses.attach', [
        'collection' => $collection->id,
        'analysis' => $analysis->id,
    ]))->assertOk();

    postJson(route('collections.analyses.attach', [
        'collection' => $collection->id,
        'analysis' => $analysis->id,
    ]))->assertOk();

    expect($collection->analyses()->count())->toBe(1);
});

it('returns 404 when the collection belongs to another user', function () {
    $user = User::factory()->create();
    $collection = Collection::factory()->for(User::factory()->create())->create();
    $analysis = Analysis::factory()->for($user)->create();

    Sanctum::actingAs($user);

    postJson(route('collections.analyses.attach', [
        'collection' => $collection->id,
        'analysis' => $analysis->id,
    ]))->assertNotFound();
});

it('returns 404 when the analysis belongs to another user', function () {
    $user = User::factory()->create();
    $collection = Collection::factory()->for($user)->create();
    $analysis = Analysis::factory()->for(User::factory()->create())->create();

    Sanctum::actingAs($user);

    postJson(route('collections.analyses.attach', [
        'collection' => $collection->id,
        'analysis' => $analysis->id,
    ]))->assertNotFound();
});
