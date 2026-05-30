<?php

use App\Models\Analysis;
use App\Models\Collection;
use App\Models\User;

it('lists only the authenticated user collections, paginated, with analyses_count', function () {
    $user = User::factory()->create();

    $collection = Collection::factory()->for($user)->create();
    $analyses = Analysis::factory()->count(2)->for($user)->create();
    $collection->analyses()->attach($analyses->pluck('id'));

    Collection::factory()->for($user)->create();

    $response = $this->actingAs($user)->getJson('/api/collections');

    $response->assertOk()
        ->assertJsonStructure([
            'data' => [['id', 'name', 'description', 'analyses_count', 'created_at']],
            'links',
            'meta',
        ])
        ->assertJsonCount(2, 'data');

    $counts = collect($response->json('data'))->pluck('analyses_count', 'id');
    expect($counts[$collection->id])->toBe(2);
});

it('does not include collections from another user', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $own = Collection::factory()->for($user)->create();
    Collection::factory()->for($other)->create();

    $response = $this->actingAs($user)->getJson('/api/collections');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $own->id);
});

it('returns 401 when unauthenticated', function () {
    $this->getJson('/api/collections')->assertUnauthorized();
});
