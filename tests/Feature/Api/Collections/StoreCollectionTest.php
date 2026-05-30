<?php

use App\Models\Collection;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\postJson;

it('creates a collection for the authenticated user', function () {
    $user = User::factory()->create();

    Sanctum::actingAs($user);

    $response = postJson(route('collections.store'), [
        'name' => 'Wishlist',
        'description' => 'Things I want to buy',
    ]);

    $response->assertCreated();
    $response->assertJsonStructure([
        'data' => ['id', 'name', 'description', 'analyses_count', 'created_at'],
    ]);
    $response->assertJsonPath('data.name', 'Wishlist');
    $response->assertJsonPath('data.analyses_count', 0);

    $this->assertDatabaseHas('collections', [
        'user_id' => $user->id,
        'name' => 'Wishlist',
        'description' => 'Things I want to buy',
    ]);
});

it('returns 422 when name is missing', function () {
    Sanctum::actingAs(User::factory()->create());

    postJson(route('collections.store'), ['description' => 'No name'])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('name');
});

it('returns 422 when name is duplicated for the same user', function () {
    $user = User::factory()->create();
    Collection::factory()->for($user)->create(['name' => 'Wishlist']);

    Sanctum::actingAs($user);

    postJson(route('collections.store'), ['name' => 'Wishlist'])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('name');
});

it('allows the same name for different users', function () {
    $other = User::factory()->create();
    Collection::factory()->for($other)->create(['name' => 'Wishlist']);

    Sanctum::actingAs(User::factory()->create());

    postJson(route('collections.store'), ['name' => 'Wishlist'])
        ->assertCreated();
});
