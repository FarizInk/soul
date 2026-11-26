<?php

use App\Actions\ShortLink\RecordShortLinkClick;
use App\Models\ShortLink;
use App\Models\ShortLinkClick;

test('redirects with 302 and no-store', function () {
    ShortLink::factory()->create(['slug' => 'abc', 'destination_url' => 'https://example.com/page']);

    $response = $this->get('/s/abc');

    $response->assertStatus(302)->assertRedirect('https://example.com/page');
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

test('slug lookup is case-insensitive', function () {
    ShortLink::factory()->create(['slug' => 'mylink', 'destination_url' => 'https://example.com']);

    $this->get('/s/MyLink')->assertRedirect('https://example.com');
});

test('missing, inactive and expired links return 404', function () {
    ShortLink::factory()->create(['slug' => 'off', 'is_active' => false]);
    ShortLink::factory()->create(['slug' => 'old', 'expires_at' => now()->subMinute()]);

    foreach (['nope', 'off', 'old'] as $slug) {
        $this->get("/s/{$slug}")->assertNotFound();
    }

    expect(ShortLinkClick::count())->toBe(0);
});

test('a link expiring in the future still redirects', function () {
    ShortLink::factory()->create(['slug' => 'soon', 'destination_url' => 'https://example.com', 'expires_at' => now()->addHour()]);

    $this->get('/s/soon')->assertRedirect('https://example.com');
});

test('incoming query merges into destination and keeps fragment', function () {
    ShortLink::factory()->create(['slug' => 'q', 'destination_url' => 'https://example.com/a?ref=x&utm_source=old#top']);

    $this->get('/s/q?utm_source=wa')->assertRedirect('https://example.com/a?ref=x&utm_source=wa#top');

    expect(ShortLinkClick::first()->query_string)->toBe('utm_source=wa');
});

test('destination is untouched when there is no incoming query', function () {
    ShortLink::factory()->create(['slug' => 'plain', 'destination_url' => 'https://example.com/a?ref=x#top']);

    $this->get('/s/plain')->assertRedirect('https://example.com/a?ref=x#top');
});

test('human click is recorded and counted', function () {
    $link = ShortLink::factory()->create(['slug' => 'h']);

    $this->withHeaders([
        'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Safari/605.1.15',
        'CF-IPCountry' => 'SG',
    ])->get('/s/h');

    $link->refresh();
    expect($link->clicks_count)->toBe(1)
        ->and($link->last_clicked_at)->not->toBeNull()
        ->and(ShortLinkClick::first())->country->toBe('SG')->is_bot->toBeFalse()->browser->toBe('Safari');
});

test('preview bots are redirected but not counted', function () {
    $link = ShortLink::factory()->create(['slug' => 'b', 'destination_url' => 'https://example.com']);

    $this->withHeaders(['User-Agent' => 'WhatsApp/2.23.20.0 A'])->get('/s/b')->assertRedirect('https://example.com');

    expect($link->refresh()->clicks_count)->toBe(0)
        ->and(ShortLinkClick::first()->is_bot)->toBeTrue();
});

test('a recording failure still redirects', function () {
    ShortLink::factory()->create(['slug' => 'f', 'destination_url' => 'https://example.com']);
    $this->mock(RecordShortLinkClick::class)->shouldReceive('execute')->andThrow(new RuntimeException('db locked'));

    $this->get('/s/f')->assertRedirect('https://example.com');
});

test('the redirect does not start a session', function () {
    ShortLink::factory()->create(['slug' => 'ns']);

    $this->get('/s/ns')->assertCookieMissing(config('session.cookie'));
});

test('a facebook click keeps a plus-encoded destination query intact', function () {
    ShortLink::factory()->create(['slug' => 'maps', 'destination_url' => 'https://maps.example.com/?q=Monas+Jakarta']);

    $this->get('/s/maps?fbclid=IwAR0abc')->assertRedirect('https://maps.example.com/?q=Monas+Jakarta&fbclid=IwAR0abc');
});

test('head requests redirect without recording a click', function () {
    $link = ShortLink::factory()->create(['slug' => 'head', 'destination_url' => 'https://example.com']);

    $this->call('HEAD', '/s/head', server: ['HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/130.0 Safari/537.36'])
        ->assertRedirect('https://example.com');

    expect(ShortLinkClick::count())->toBe(0)->and($link->refresh()->clicks_count)->toBe(0);
});
