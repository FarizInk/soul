<?php

use App\Models\ApiKey;
use App\Models\ShortLink;
use App\Models\User;

use function Pest\Laravel\actingAs;

beforeEach(fn () => $this->admin = User::factory()->create(['is_admin' => true]));

function plainApiKeyFor(User $user): string
{
    $key = ApiKey::generateKey();
    ApiKey::create(['user_id' => $user->id, 'name' => 'test', 'key' => $key['hashed'], 'key_prefix' => $key['prefix']]);

    return $key['plain'];
}

test('admin can create, list, update, toggle and delete links', function () {
    $id = actingAs($this->admin)
        ->postJson(route('api.links.store'), ['destination_url' => 'https://example.com', 'slug' => 'CV'])
        ->assertCreated()
        ->assertJsonPath('slug', 'cv')
        ->assertJsonStructure(['id', 'short_url'])
        ->json('id');

    actingAs($this->admin)->getJson(route('api.links.index', ['search' => 'cv']))->assertOk()->assertJsonCount(1, 'data');
    actingAs($this->admin)->getJson(route('api.links.show', $id))->assertOk()->assertJsonPath('slug', 'cv');
    actingAs($this->admin)->patchJson(route('api.links.update', $id), ['title' => 'My CV'])->assertOk()->assertJsonPath('title', 'My CV');
    actingAs($this->admin)->patchJson(route('api.links.toggle', $id))->assertOk()->assertJsonPath('is_active', false);
    actingAs($this->admin)->deleteJson(route('api.links.destroy', $id))->assertNoContent();

    expect(ShortLink::count())->toBe(0);
});

test('index is paginated, latest first and searchable', function () {
    ShortLink::factory()->create(['slug' => 'older', 'created_at' => now()->subDay()]);
    ShortLink::factory()->create(['slug' => 'newer']);

    actingAs($this->admin)->getJson(route('api.links.index'))
        ->assertOk()
        ->assertJsonPath('data.0.slug', 'newer')
        ->assertJsonPath('per_page', 20);

    actingAs($this->admin)->getJson(route('api.links.index', ['search' => 'old']))->assertJsonCount(1, 'data');
});

test('stats endpoint returns the stats shape', function () {
    $link = ShortLink::factory()->create();

    actingAs($this->admin)->getJson(route('api.links.stats', [$link, 'range' => '7d']))
        ->assertOk()
        ->assertJsonPath('range', '7d')
        ->assertJsonCount(7, 'daily')
        ->assertJsonStructure(['totals' => ['clicks', 'unique_visitors', 'bot_clicks'], 'referrers', 'countries', 'devices', 'browsers', 'os']);
});

test('an admin api key works', function () {
    $this->withToken(plainApiKeyFor($this->admin))->getJson(route('api.links.index'))->assertOk();
});

test('non-admin users and their api keys are forbidden', function () {
    $user = User::factory()->create(['is_admin' => false]);

    actingAs($user)->getJson(route('api.links.index'))->assertForbidden();

    auth()->logout();
    $this->withToken(plainApiKeyFor($user))->getJson(route('api.links.index'))->assertForbidden();
});

test('guests get 401', function () {
    $this->getJson(route('api.links.index'))->assertUnauthorized();
});

test('updating to a slug that is already taken fails validation', function () {
    ShortLink::factory()->create(['slug' => 'taken']);
    $link = ShortLink::factory()->create(['slug' => 'mine']);

    actingAs($this->admin)->patchJson(route('api.links.update', $link), ['slug' => 'TAKEN'])->assertJsonValidationErrors('slug');
    actingAs($this->admin)->patchJson(route('api.links.update', $link), ['slug' => 'MINE'])->assertOk()->assertJsonPath('slug', 'mine');
});

test('creating with a javascript destination is rejected', function () {
    actingAs($this->admin)->postJson(route('api.links.store'), ['destination_url' => 'javascript:alert(1)'])
        ->assertJsonValidationErrors('destination_url');
});
