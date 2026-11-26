<?php

use App\Models\ShortLink;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->withoutVite();
    actingAs(User::factory()->create(['is_admin' => true]));
});

test('index shows links with the selected link stats', function () {
    $old = ShortLink::factory()->create(['created_at' => now()->subDay()]);
    $new = ShortLink::factory()->create();

    $this->get(route('links.index', ['link' => $old->id, 'range' => '7d']))
        ->assertInertia(fn (Assert $p) => $p->component('links/index')
            ->has('links', 2)
            ->where('links.0.id', $new->id)
            ->where('links.0.short_url', $new->short_url)
            ->where('selected.id', $old->id)
            ->where('stats.range', '7d')
            ->has('stats.daily', 7)
            ->where('filters.range', '7d')
            ->has('shortBase'));
});

test('index selects the newest link by default and filters by search', function () {
    ShortLink::factory()->create(['slug' => 'alpha', 'created_at' => now()->subDay()]);
    $beta = ShortLink::factory()->create(['slug' => 'beta']);

    $this->get(route('links.index'))
        ->assertInertia(fn (Assert $p) => $p->where('selected.id', $beta->id)->where('stats.range', '30d'));

    $this->get(route('links.index', ['search' => 'alp']))
        ->assertInertia(fn (Assert $p) => $p->has('links', 1)->where('links.0.slug', 'alpha'));
});

test('index with no links has no selection', function () {
    $this->get(route('links.index'))
        ->assertInertia(fn (Assert $p) => $p->has('links', 0)->where('selected', null)->where('stats', null));
});

test('store creates a link and selects it', function () {
    $this->post(route('links.store'), ['destination_url' => 'https://example.com', 'slug' => 'hi'])
        ->assertRedirect(route('links.index', ['link' => ShortLink::firstWhere('slug', 'hi')->id]));
});

test('store with an invalid destination returns errors', function () {
    $this->from(route('links.index'))
        ->post(route('links.store'), ['destination_url' => 'javascript:alert(1)'])
        ->assertSessionHasErrors('destination_url');
});

test('update changes the link and keeps it selected', function () {
    $link = ShortLink::factory()->create(['slug' => 'a']);

    $this->put(route('links.update', $link), ['slug' => 'b', 'title' => 'Bee'])
        ->assertRedirect(route('links.index', ['link' => $link->id]));

    expect($link->refresh())->slug->toBe('b')->title->toBe('Bee');
});

test('toggle and destroy work from the page', function () {
    $link = ShortLink::factory()->create();

    $this->patch(route('links.toggle', $link))->assertRedirect();
    expect($link->refresh()->is_active)->toBeFalse();

    $this->delete(route('links.destroy', $link))->assertRedirect(route('links.index'));
    expect(ShortLink::count())->toBe(0);
});

test('non-admins cannot open the page', function () {
    actingAs(User::factory()->create(['is_admin' => false]))->get(route('links.index'))->assertForbidden();
});
