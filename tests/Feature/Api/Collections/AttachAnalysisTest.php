<?php

use App\Models\Analysis;
use App\Models\Collection;
use App\Models\User;

it('links one of the user analyses to one of the user collections', function () {
    $user = User::factory()->create();
    $collection = Collection::factory()->for($user)->create();
    $analysis = Analysis::factory()->for($user)->create();

    $response = $this->actingAs($user)
        ->postJson("/api/collections/{$collection->id}/analyses/{$analysis->id}");

    $response->assertOk()
        ->assertJsonPath('data.analyses_count', 1)
        ->assertJsonCount(1, 'data.analyses');

    expect($collection->analyses()->count())->toBe(1);
});

it('is idempotent on repeated attach', function () {
    $user = User::factory()->create();
    $collection = Collection::factory()->for($user)->create();
    $analysis = Analysis::factory()->for($user)->create();

    $this->actingAs($user)->postJson("/api/collections/{$collection->id}/analyses/{$analysis->id}")->assertOk();
    $this->actingAs($user)->postJson("/api/collections/{$collection->id}/analyses/{$analysis->id}")->assertOk();

    expect($collection->analyses()->count())->toBe(1);
});

it('returns 404 when the collection belongs to another user', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $collection = Collection::factory()->for($other)->create();
    $analysis = Analysis::factory()->for($user)->create();

    $this->actingAs($user)
        ->postJson("/api/collections/{$collection->id}/analyses/{$analysis->id}")
        ->assertNotFound();

    expect($collection->analyses()->count())->toBe(0);
});

it('returns 404 when the analysis belongs to another user', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $collection = Collection::factory()->for($user)->create();
    $analysis = Analysis::factory()->for($other)->create();

    $this->actingAs($user)
        ->postJson("/api/collections/{$collection->id}/analyses/{$analysis->id}")
        ->assertNotFound();

    expect($collection->analyses()->count())->toBe(0);
});
