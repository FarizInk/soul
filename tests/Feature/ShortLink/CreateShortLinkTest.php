<?php

use App\Actions\ShortLink\CreateShortLink;
use App\Http\Requests\ShortLink\StoreShortLinkRequest;
use App\Models\ShortLink;
use App\Models\ShortLinkClick;
use Illuminate\Support\Facades\Validator;

test('creates a link with a custom slug, lowercased', function () {
    $link = app(CreateShortLink::class)->execute(['destination_url' => 'https://example.com', 'slug' => 'My-Link']);

    expect($link->slug)->toBe('my-link')
        ->and($link->is_active)->toBeTrue();
});

test('generates a 6 char unambiguous slug when none is given', function () {
    $link = app(CreateShortLink::class)->execute(['destination_url' => 'https://example.com']);

    expect($link->slug)->toMatch('/^[abcdefghijkmnpqrstuvwxyz23456789]{6}$/');
});

test('short_url uses the configured base url', function () {
    config(['shortlinks.base_url' => 'https://fariz.dev/s']);

    expect(ShortLink::factory()->create(['slug' => 'abc'])->short_url)->toBe('https://fariz.dev/s/abc');
});

test('destination must be http or https', function (string $url) {
    $v = Validator::make(['destination_url' => $url], (new StoreShortLinkRequest)->rules());

    expect($v->fails())->toBeTrue();
})->with(['javascript:alert(1)', 'ftp://example.com/x', 'not a url']);

test('a valid http destination passes validation', function () {
    $v = Validator::make(['destination_url' => 'https://example.com/a?b=c'], (new StoreShortLinkRequest)->rules());

    expect($v->fails())->toBeFalse();
});

test('slug must be unique and match the allowed pattern', function (string $slug) {
    ShortLink::factory()->create(['slug' => 'taken']);

    $v = Validator::make(['destination_url' => 'https://x.test', 'slug' => strtolower($slug)], (new StoreShortLinkRequest)->rules());

    expect($v->fails())->toBeTrue();
})->with(['taken', 'has space', 'UPPER_', str_repeat('a', 65)]);

test('deleting a link deletes its clicks', function () {
    $link = ShortLink::factory()->create();
    $link->clicks()->create(['clicked_at' => now(), 'is_bot' => false, 'visitor_hash' => 'h', 'device_type' => 'desktop']);

    $link->delete();

    expect(ShortLinkClick::count())->toBe(0);
});
