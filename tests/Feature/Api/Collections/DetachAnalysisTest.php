<?php

use App\Models\Analysis;
use App\Models\Collection;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\deleteJson;

it('unlinks the analysis and keeps it in the database', function () {
    $user = User::factory()->create();
    $collection = Collection::factory()->for($user)->create();
    $analysis = Analysis::factory()->for($user)->create();
    $collection->analyses()->attach($analysis->id);

    Sanctum::actingAs($user);

    deleteJson(route('collections.analyses.detach', [
        'collection' => $collection->id,
        'analysis' => $analysis->id,
    ]))->assertNoContent();

    expect($collection->analyses()->count())->toBe(0);
    $this->assertDatabaseHas('analyses', ['id' => $analysis->id]);
});

it('does not break when detaching something not linked', function () {
    $user = User::factory()->create();
    $collection = Collection::factory()->for($user)->create();
    $analysis = Analysis::factory()->for($user)->create();

    Sanctum::actingAs($user);

    deleteJson(route('collections.analyses.detach', [
        'collection' => $collection->id,
        'analysis' => $analysis->id,
    ]))->assertNoContent();

    expect($collection->analyses()->count())->toBe(0);
});

it('returns 404 when the collection belongs to another user', function () {
    $user = User::factory()->create();
    $collection = Collection::factory()->for(User::factory()->create())->create();
    $analysis = Analysis::factory()->for($user)->create();

    Sanctum::actingAs($user);

    deleteJson(route('collections.analyses.detach', [
        'collection' => $collection->id,
        'analysis' => $analysis->id,
    ]))->assertNotFound();
});

it('returns 404 when the analysis belongs to another user', function () {
    $user = User::factory()->create();
    $collection = Collection::factory()->for($user)->create();
    $analysis = Analysis::factory()->for(User::factory()->create())->create();

    Sanctum::actingAs($user);

    deleteJson(route('collections.analyses.detach', [
        'collection' => $collection->id,
        'analysis' => $analysis->id,
    ]))->assertNotFound();
});
