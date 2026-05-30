<?php

use App\Models\Collection;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\patchJson;

it('updates the owners name and description', function () {
    $user = User::factory()->create();
    $collection = Collection::factory()->for($user)->create(['name' => 'Old name']);

    Sanctum::actingAs($user);

    $response = patchJson(route('collections.update', ['collection' => $collection->id]), [
        'name' => 'New name',
        'description' => 'Updated description',
    ]);

    $response->assertOk();
    $response->assertJsonPath('data.name', 'New name');

    $this->assertDatabaseHas('collections', [
        'id' => $collection->id,
        'name' => 'New name',
        'description' => 'Updated description',
    ]);
});

it('returns 422 when renaming to a name used by another collection of the same user', function () {
    $user = User::factory()->create();
    Collection::factory()->for($user)->create(['name' => 'Taken']);
    $collection = Collection::factory()->for($user)->create(['name' => 'Mine']);

    Sanctum::actingAs($user);

    patchJson(route('collections.update', ['collection' => $collection->id]), ['name' => 'Taken'])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('name');
});

it('allows keeping the same name', function () {
    $user = User::factory()->create();
    $collection = Collection::factory()->for($user)->create(['name' => 'Keep me']);

    Sanctum::actingAs($user);

    patchJson(route('collections.update', ['collection' => $collection->id]), [
        'name' => 'Keep me',
        'description' => 'Just a description change',
    ])->assertOk();
});

it('returns 404 when updating another users collection', function () {
    $collection = Collection::factory()->for(User::factory()->create())->create();

    Sanctum::actingAs(User::factory()->create());

    patchJson(route('collections.update', ['collection' => $collection->id]), ['name' => 'Hacked'])
        ->assertNotFound();
});
