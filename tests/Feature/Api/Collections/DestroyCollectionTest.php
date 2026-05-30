<?php

use App\Models\Analysis;
use App\Models\Collection;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\deleteJson;

it('deletes the owners collection', function () {
    $user = User::factory()->create();
    $collection = Collection::factory()->for($user)->create();

    Sanctum::actingAs($user);

    deleteJson(route('collections.destroy', ['collection' => $collection->id]))
        ->assertNoContent();

    $this->assertDatabaseMissing('collections', ['id' => $collection->id]);
});

it('removes pivot links by cascade but keeps the analyses', function () {
    $user = User::factory()->create();
    $collection = Collection::factory()->for($user)->create();
    $analysis = Analysis::factory()->for($user)->create();
    $collection->analyses()->attach($analysis->id);

    Sanctum::actingAs($user);

    deleteJson(route('collections.destroy', ['collection' => $collection->id]))
        ->assertNoContent();

    $this->assertDatabaseMissing('analysis_collection', ['collection_id' => $collection->id]);
    $this->assertDatabaseHas('analyses', ['id' => $analysis->id]);
});

it('returns 404 when deleting another users collection', function () {
    $collection = Collection::factory()->for(User::factory()->create())->create();

    Sanctum::actingAs(User::factory()->create());

    deleteJson(route('collections.destroy', ['collection' => $collection->id]))
        ->assertNotFound();

    $this->assertDatabaseHas('collections', ['id' => $collection->id]);
});
