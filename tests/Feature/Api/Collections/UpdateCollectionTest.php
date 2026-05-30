<?php

use App\Models\Collection;
use App\Models\User;

it('updates the owner name and description', function () {
    $user = User::factory()->create();
    $collection = Collection::factory()->for($user)->create([
        'name' => 'Old name',
        'description' => 'Old description',
    ]);

    $response = $this->actingAs($user)->patchJson("/api/collections/{$collection->id}", [
        'name' => 'New name',
        'description' => 'New description',
    ]);

    $response->assertOk()
        ->assertJsonPath('data.name', 'New name')
        ->assertJsonPath('data.description', 'New description');

    expect($collection->fresh()->name)->toBe('New name');
    expect($collection->fresh()->description)->toBe('New description');
});

it('returns 422 when renaming to a name used by another collection from the same user', function () {
    $user = User::factory()->create();
    Collection::factory()->for($user)->create(['name' => 'Taken']);
    $collection = Collection::factory()->for($user)->create(['name' => 'Mine']);

    $this->actingAs($user)->patchJson("/api/collections/{$collection->id}", [
        'name' => 'Taken',
    ])->assertStatus(422)->assertJsonValidationErrors(['name']);
});

it('allows keeping the same name', function () {
    $user = User::factory()->create();
    $collection = Collection::factory()->for($user)->create(['name' => 'Keep me']);

    $this->actingAs($user)->patchJson("/api/collections/{$collection->id}", [
        'name' => 'Keep me',
        'description' => 'Updated description',
    ])->assertOk()->assertJsonPath('data.description', 'Updated description');
});

it('returns 404 when updating another user collection', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $collection = Collection::factory()->for($other)->create();

    $this->actingAs($user)->patchJson("/api/collections/{$collection->id}", [
        'name' => 'Hacked',
    ])->assertNotFound();
});
