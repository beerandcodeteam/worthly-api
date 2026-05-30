<?php

use App\Models\Analysis;
use App\Models\Collection;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\getJson;

it('returns the owners collection with analyses list and count', function () {
    $user = User::factory()->create();

    $collection = Collection::factory()->for($user)->create();
    $collection->analyses()->attach(Analysis::factory()->for($user)->count(2)->create()->pluck('id'));

    Sanctum::actingAs($user);

    $response = getJson(route('collections.show', ['collection' => $collection->id]));

    $response->assertOk();
    $response->assertJsonPath('data.id', $collection->id);
    $response->assertJsonPath('data.analyses_count', 2);
    $response->assertJsonCount(2, 'data.analyses');
});

it('returns 404 when viewing another users collection', function () {
    $collection = Collection::factory()->for(User::factory()->create())->create();

    Sanctum::actingAs(User::factory()->create());

    getJson(route('collections.show', ['collection' => $collection->id]))
        ->assertNotFound();
});

it('requires authentication', function () {
    $collection = Collection::factory()->for(User::factory()->create())->create();

    getJson(route('collections.show', ['collection' => $collection->id]))
        ->assertUnauthorized();
});
