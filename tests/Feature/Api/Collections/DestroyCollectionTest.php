<?php

use App\Models\Analysis;
use App\Models\Collection;
use App\Models\User;

it('deletes the owner collection and removes it from the database', function () {
    $user = User::factory()->create();
    $collection = Collection::factory()->for($user)->create();

    $this->actingAs($user)->deleteJson("/api/collections/{$collection->id}")->assertNoContent();

    expect(Collection::find($collection->id))->toBeNull();
});

it('removes pivot links by cascade but keeps the analyses', function () {
    $user = User::factory()->create();
    $collection = Collection::factory()->for($user)->create();
    $analysis = Analysis::factory()->for($user)->create();
    $collection->analyses()->attach($analysis->id);

    $this->actingAs($user)->deleteJson("/api/collections/{$collection->id}")->assertNoContent();

    expect(Collection::find($collection->id))->toBeNull();
    expect(Analysis::find($analysis->id))->not->toBeNull();
    $this->assertDatabaseEmpty('analysis_collection');
});

it('returns 404 when deleting another user collection', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $collection = Collection::factory()->for($other)->create();

    $this->actingAs($user)->deleteJson("/api/collections/{$collection->id}")->assertNotFound();

    expect(Collection::find($collection->id))->not->toBeNull();
});
