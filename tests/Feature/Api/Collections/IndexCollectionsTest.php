<?php

use App\Models\Analysis;
use App\Models\Collection;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\getJson;

it('lists only the authenticated users collections with analyses count', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $collection = Collection::factory()->for($user)->create();
    $collection->analyses()->attach(Analysis::factory()->for($user)->count(2)->create()->pluck('id'));

    Collection::factory()->for($user)->count(2)->create();
    Collection::factory()->for($other)->count(3)->create();

    Sanctum::actingAs($user);

    $response = getJson(route('collections.index'));

    $response->assertOk();
    $response->assertJsonCount(3, 'data');
    $response->assertJsonStructure([
        'data' => [['id', 'name', 'description', 'analyses_count', 'created_at']],
    ]);
});

it('does not include collections from another user', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    Collection::factory()->for($other)->create();

    Sanctum::actingAs($user);

    getJson(route('collections.index'))
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('requires authentication', function () {
    getJson(route('collections.index'))->assertUnauthorized();
});
