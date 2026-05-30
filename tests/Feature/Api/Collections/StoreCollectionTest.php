<?php

use App\Models\Collection;
use App\Models\User;

it('creates a collection scoped to the authenticated user and returns the resource', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson('/api/collections', [
        'name' => 'Headphones',
        'description' => 'Audio gear to compare',
    ]);

    $response->assertCreated()
        ->assertJsonStructure([
            'data' => ['id', 'name', 'description', 'analyses_count', 'created_at'],
        ])
        ->assertJsonPath('data.name', 'Headphones')
        ->assertJsonPath('data.description', 'Audio gear to compare')
        ->assertJsonPath('data.analyses_count', 0);

    expect(Collection::count())->toBe(1);
    expect(Collection::first()->user_id)->toBe($user->id);
});

it('returns 422 when name is missing', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/api/collections', [
        'description' => 'No name',
    ])->assertStatus(422)->assertJsonValidationErrors(['name']);

    expect(Collection::count())->toBe(0);
});

it('returns 422 when name is duplicated for the same user', function () {
    $user = User::factory()->create();
    Collection::factory()->for($user)->create(['name' => 'Duplicate']);

    $this->actingAs($user)->postJson('/api/collections', [
        'name' => 'Duplicate',
    ])->assertStatus(422)->assertJsonValidationErrors(['name']);

    expect(Collection::count())->toBe(1);
});

it('allows the same name for different users', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    Collection::factory()->for($other)->create(['name' => 'Shared name']);

    $this->actingAs($user)->postJson('/api/collections', [
        'name' => 'Shared name',
    ])->assertCreated();

    expect(Collection::where('name', 'Shared name')->count())->toBe(2);
});
