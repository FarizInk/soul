<?php

use App\Actions\ShortLink\GetShortLinkStats;
use App\Models\ShortLink;
use App\Models\ShortLinkClick;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

beforeEach(fn () => config(['shortlinks.timezone' => 'Asia/Jakarta']));

function clickAt(ShortLink $link, Carbon|string $at, array $overrides = []): ShortLinkClick
{
    return $link->clicks()->create([
        'clicked_at' => $at instanceof Carbon ? $at : Carbon::parse($at, 'UTC'),
        'device_type' => 'desktop',
        'browser' => 'Chrome',
        'os' => 'macOS',
        'is_bot' => false,
        'visitor_hash' => Str::random(32),
        ...$overrides,
    ]);
}

test('daily series groups by configured timezone', function () {
    $this->travelTo(Carbon::parse('2026-11-26 05:00', 'UTC')); // 12:00 WIB
    $link = ShortLink::factory()->create(['created_at' => now()->subDays(10)]);
    clickAt($link, '2026-11-24 16:30'); // 23:30 WIB on the 24th
    clickAt($link, '2026-11-24 17:30'); // 00:30 WIB on the 25th

    $daily = collect(app(GetShortLinkStats::class)->execute($link, '7d')['daily'])->pluck('clicks', 'date');

    expect($daily)->toHaveCount(7)
        ->and($daily['2026-11-24'])->toBe(1)
        ->and($daily['2026-11-25'])->toBe(1)
        ->and($daily->keys()->first())->toBe('2026-11-20')
        ->and($daily->keys()->last())->toBe('2026-11-26');
});

test('totals exclude bots and count unique visitors', function () {
    $link = ShortLink::factory()->create();
    clickAt($link, now(), ['visitor_hash' => 'a']);
    clickAt($link, now(), ['visitor_hash' => 'a']);
    clickAt($link, now(), ['visitor_hash' => 'b']);
    clickAt($link, now(), ['visitor_hash' => 'z', 'is_bot' => true, 'device_type' => 'bot', 'browser' => null, 'os' => null]);

    expect(app(GetShortLinkStats::class)->execute($link)['totals'])
        ->toBe(['clicks' => 3, 'unique_visitors' => 2, 'bot_clicks' => 1]);
});

test('bots can be included on request', function () {
    $link = ShortLink::factory()->create();
    clickAt($link, now());
    clickAt($link, now(), ['is_bot' => true, 'device_type' => 'bot']);

    $stats = app(GetShortLinkStats::class)->execute($link, '30d', includeBots: true);

    expect($stats['totals']['clicks'])->toBe(2)
        ->and($stats['totals']['bot_clicks'])->toBe(1);
});

test('breakdowns are ranked and label nulls', function () {
    $link = ShortLink::factory()->create();
    clickAt($link, now(), ['referrer_host' => 'twitter.com', 'country' => 'ID']);
    clickAt($link, now(), ['referrer_host' => 'twitter.com', 'country' => 'ID']);
    clickAt($link, now(), ['browser' => null]);

    $stats = app(GetShortLinkStats::class)->execute($link);

    expect($stats['referrers'])->toBe([['label' => 'twitter.com', 'count' => 2], ['label' => 'Direct', 'count' => 1]])
        ->and($stats['countries'])->toBe([['label' => 'ID', 'count' => 2], ['label' => 'Unknown', 'count' => 1]])
        ->and($stats['browsers'])->toBe([['label' => 'Chrome', 'count' => 2], ['label' => 'Unknown', 'count' => 1]])
        ->and($stats['devices'])->toBe([['label' => 'desktop', 'count' => 3]]);
});

test('breakdowns keep only the top 10', function () {
    $link = ShortLink::factory()->create();
    foreach (range(1, 12) as $i) {
        clickAt($link, now(), ['referrer_host' => "site{$i}.test"]);
    }

    expect(app(GetShortLinkStats::class)->execute($link)['referrers'])->toHaveCount(10);
});

test('clicks outside the range are ignored and bad ranges fall back to 30d', function () {
    $link = ShortLink::factory()->create(['created_at' => now()->subDays(100)]);
    clickAt($link, now()->subDays(40));

    $stats = app(GetShortLinkStats::class)->execute($link, 'bogus');

    expect($stats['range'])->toBe('30d')
        ->and($stats['daily'])->toHaveCount(30)
        ->and($stats['totals']['clicks'])->toBe(0)
        ->and(app(GetShortLinkStats::class)->execute($link, 'all')['totals']['clicks'])->toBe(1);
});

test('the all range starts at the link creation day', function () {
    $this->travelTo(Carbon::parse('2026-11-26 05:00', 'UTC'));
    $link = ShortLink::factory()->create(['created_at' => Carbon::parse('2026-11-22 20:00', 'UTC')]); // 23 Nov WIB

    $daily = app(GetShortLinkStats::class)->execute($link, 'all')['daily'];

    expect($daily[0]['date'])->toBe('2026-11-23')->and($daily)->toHaveCount(4);
});
