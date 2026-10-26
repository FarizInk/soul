<?php

use App\Models\Tag;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

test('can list tags', function () {
    Tag::factory()->count(3)->create();

    actingAs(User::factory()->create())
        ->get(route('api.tags.index'))
        ->assertOk()
        ->assertJsonCount(3, 'data');
});

test('can create tag', function () {
    $user = User::factory()->create();

    $response = actingAs($user)
        ->post(route('api.tags.store'), [
            'tag' => 'important',
            'name' => 'Important Items',
            'color' => '#ff0000',
        ])
        ->assertCreated()
        ->assertJsonPath('tag', 'important')
        ->assertJsonPath('name', 'Important Items')
        ->assertJsonPath('color', '#ff0000');

    $this->assertDatabaseHas('tags', [
        'tag' => 'important',
        'name' => 'Important Items',
    ]);
});

test('can create tag with minimal data', function () {
    $user = User::factory()->create();

    actingAs($user)
        ->post(route('api.tags.store'), [
            'tag' => 'work',
        ])
        ->assertCreated()
        ->assertJsonPath('tag', 'work');
});

test('can update tag column', function () {
    $user = User::factory()->create();
    $tag = Tag::factory()->create(['tag' => 'old-tag', 'name' => 'Old Name']);

    actingAs($user)
        ->put(route('api.tags.update', $tag), [
            'tag' => 'new-tag',
        ])
        ->assertOk()
        ->assertJsonPath('tag', 'new-tag');

    expect($tag->fresh()->tag)->toBe('new-tag');
    expect($tag->fresh()->name)->toBe('Old Name'); // name unchanged
});

test('can show single tag', function () {
    $user = User::factory()->create();
    $tag = Tag::factory()->create([
        'tag' => 'showme',
        'name' => 'Show Me Tag',
    ]);

    actingAs($user)
        ->get(route('api.tags.show', $tag))
        ->assertOk()
        ->assertJsonPath('tag', 'showme')
        ->assertJsonPath('name', 'Show Me Tag');
});

test('can update tag properties', function () {
    $user = User::factory()->create();
    $tag = Tag::factory()->create([
        'name' => 'Old Name',
        'color' => '#000000',
    ]);

    actingAs($user)
        ->put(route('api.tags.update', $tag), [
            'name' => 'Updated Name',
            'color' => '#ffffff',
        ])
        ->assertOk()
        ->assertJsonPath('name', 'Updated Name')
        ->assertJsonPath('color', '#ffffff');

    expect($tag->fresh()->name)->toBe('Updated Name');
    expect($tag->fresh()->color)->toBe('#ffffff');
});

test('can delete tag', function () {
    $user = User::factory()->create();
    $tag = Tag::factory()->create(['tag' => 'deleteme']);

    actingAs($user)
        ->delete(route('api.tags.destroy', $tag))
        ->assertNoContent();

    expect($tag->fresh()->deleted_at)->not->toBeNull();
});

test('requires authentication for index', function () {
    get(route('api.tags.index'))
        ->assertUnauthorized();
});

test('requires authentication for store', function () {
    post(route('api.tags.store'), [
        'tag' => 'test',
    ])
        ->assertUnauthorized();
});

test('requires authentication for show', function () {
    $tag = Tag::factory()->create();

    get(route('api.tags.show', $tag))
        ->assertUnauthorized();
});

test('requires authentication for update', function () {
    $tag = Tag::factory()->create();

    put(route('api.tags.update', $tag), [
        'name' => 'Updated',
    ])
        ->assertUnauthorized();
});

test('requires authentication for destroy', function () {
    $tag = Tag::factory()->create();

    delete(route('api.tags.destroy', $tag))
        ->assertUnauthorized();
});

test('validates required field on store', function () {
    $user = User::factory()->create();

    actingAs($user)
        ->post(route('api.tags.store'), [])
        ->assertStatus(302);
});

test('validates tag is unique', function () {
    $user = User::factory()->create();
    Tag::factory()->create(['tag' => 'taken']);

    actingAs($user)
        ->post(route('api.tags.store'), [
            'tag' => 'taken',
            'name' => 'Some Name',
        ])
        ->assertStatus(302);
});

test('validates tag is unique except self on update', function () {
    $user = User::factory()->create();
    $tag1 = Tag::factory()->create(['tag' => 'tag1']);
    Tag::factory()->create(['tag' => 'tag2']);

    actingAs($user)
        ->put(route('api.tags.update', $tag1), [
            'tag' => 'tag2',
        ])
        ->assertStatus(302);
});

test('validates max length on store', function () {
    $user = User::factory()->create();

    actingAs($user)
        ->post(route('api.tags.store'), [
            'tag' => str_repeat('a', 51),
            'name' => str_repeat('b', 256),
            'color' => '#12345678',
        ])
        ->assertStatus(302);
});

test('validates hex color format', function () {
    $user = User::factory()->create();

    actingAs($user)
        ->post(route('api.tags.store'), [
            'tag' => 'test',
            'color' => 'invalid-color',
        ])
        ->assertStatus(302);
});
