<?php

use App\Models\Analysis;
use App\Models\Collection;
use App\Models\User;

it('unlinks the analysis, keeps the analysis, and leaves no pivot rows', function () {
    $user = User::factory()->create();
    $collection = Collection::factory()->for($user)->create();
    $analysis = Analysis::factory()->for($user)->create();
    $collection->analyses()->attach($analysis->id);

    $this->actingAs($user)
        ->deleteJson("/api/collections/{$collection->id}/analyses/{$analysis->id}")
        ->assertNoContent();

    expect($collection->analyses()->count())->toBe(0);
    expect(Analysis::find($analysis->id))->not->toBeNull();
});

it('does not break when detaching something not linked', function () {
    $user = User::factory()->create();
    $collection = Collection::factory()->for($user)->create();
    $analysis = Analysis::factory()->for($user)->create();

    $this->actingAs($user)
        ->deleteJson("/api/collections/{$collection->id}/analyses/{$analysis->id}")
        ->assertNoContent();

    expect($collection->analyses()->count())->toBe(0);
});

it('returns 404 when the collection belongs to another user', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $collection = Collection::factory()->for($other)->create();
    $analysis = Analysis::factory()->for($user)->create();

    $this->actingAs($user)
        ->deleteJson("/api/collections/{$collection->id}/analyses/{$analysis->id}")
        ->assertNotFound();
});

it('returns 404 when the analysis belongs to another user', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $collection = Collection::factory()->for($user)->create();
    $analysis = Analysis::factory()->for($other)->create();
    $collection->analyses()->attach($analysis->id);

    $this->actingAs($user)
        ->deleteJson("/api/collections/{$collection->id}/analyses/{$analysis->id}")
        ->assertNotFound();

    expect($collection->analyses()->count())->toBe(1);
});
