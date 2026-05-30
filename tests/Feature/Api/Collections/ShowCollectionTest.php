<?php

use App\Models\Analysis;
use App\Models\Collection;
use App\Models\User;

it('returns the owner collection with the analyses list and analyses_count', function () {
    $user = User::factory()->create();
    $collection = Collection::factory()->for($user)->create();
    $analyses = Analysis::factory()->count(2)->for($user)->create();
    $collection->analyses()->attach($analyses->pluck('id'));

    $response = $this->actingAs($user)->getJson("/api/collections/{$collection->id}");

    $response->assertOk()
        ->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'description',
                'analyses_count',
                'analyses' => [['id', 'product_name', 'input_type', 'recommendation', 'created_at']],
                'created_at',
            ],
        ])
        ->assertJsonPath('data.analyses_count', 2)
        ->assertJsonCount(2, 'data.analyses');
});

it('returns 404 when viewing another user collection', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $collection = Collection::factory()->for($other)->create();

    $this->actingAs($user)->getJson("/api/collections/{$collection->id}")->assertNotFound();
});

it('returns 401 when unauthenticated', function () {
    $collection = Collection::factory()->create();

    $this->getJson("/api/collections/{$collection->id}")->assertUnauthorized();
});
