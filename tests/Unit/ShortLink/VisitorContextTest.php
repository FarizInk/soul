<?php

use App\Support\ShortLink\VisitorContext;
use Illuminate\Http\Request;
use Tests\TestCase;

uses(TestCase::class);

it('parses a desktop chrome visit', function () {
    $c = VisitorContext::fromRequest(Request::create('/s/a', 'GET', server: [
        'HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36',
        'HTTP_CF_CONNECTING_IP' => '203.0.113.9',
        'HTTP_CF_IPCOUNTRY' => 'ID',
        'HTTP_REFERER' => 'https://www.Twitter.com/x/status/1',
    ]));

    expect($c)
        ->isBot->toBeFalse()
        ->deviceType->toBe('desktop')
        ->browser->toBe('Chrome')
        ->os->toBe('Windows')
        ->country->toBe('ID')
        ->referrerHost->toBe('twitter.com')
        ->referrerUrl->toBe('https://www.Twitter.com/x/status/1');
});

it('tells edge apart from chrome', function () {
    $c = VisitorContext::fromRequest(Request::create('/', server: [
        'HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36 Edg/130.0',
    ]));

    expect($c->browser)->toBe('Edge');
});

it('flags preview bots and empty user agents', function (string $ua) {
    $c = VisitorContext::fromRequest(Request::create('/s/a', server: ['HTTP_USER_AGENT' => $ua]));

    expect($c->isBot)->toBeTrue()
        ->and($c->deviceType)->toBe('bot');
})->with(['WhatsApp/2.23.20.0 A', 'TelegramBot (like TwitterBot)', 'facebookexternalhit/1.1', 'curl/8.4.0', '']);

it('detects iphone safari and ipad', function () {
    $iphone = VisitorContext::fromRequest(Request::create('/', server: ['HTTP_USER_AGENT' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1']));
    $ipad = VisitorContext::fromRequest(Request::create('/', server: ['HTTP_USER_AGENT' => 'Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1']));

    expect([$iphone->deviceType, $iphone->browser, $iphone->os])->toBe(['mobile', 'Safari', 'iOS'])
        ->and($ipad->deviceType)->toBe('tablet');
});

it('detects android mobile', function () {
    $c = VisitorContext::fromRequest(Request::create('/', server: ['HTTP_USER_AGENT' => 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Mobile Safari/537.36']));

    expect([$c->deviceType, $c->browser, $c->os])->toBe(['mobile', 'Chrome', 'Android']);
});

it('drops unknown country codes and never exposes the raw ip', function () {
    $c = VisitorContext::fromRequest(Request::create('/', server: [
        'HTTP_CF_IPCOUNTRY' => 'XX',
        'HTTP_CF_CONNECTING_IP' => '198.51.100.7',
        'HTTP_USER_AGENT' => 'Mozilla/5.0',
    ]));

    expect($c->country)->toBeNull()
        ->and($c->visitorHash)->toHaveLength(32)->not->toContain('198.51.100.7');
});

it('falls back to request ip when cloudflare header is missing', function () {
    $a = VisitorContext::fromRequest(Request::create('/', server: ['REMOTE_ADDR' => '10.0.0.1', 'HTTP_USER_AGENT' => 'X']));
    $b = VisitorContext::fromRequest(Request::create('/', server: ['REMOTE_ADDR' => '10.0.0.2', 'HTTP_USER_AGENT' => 'X']));

    expect($a->visitorHash)->not->toBe($b->visitorHash);
});

it('keeps the raw incoming query string', function () {
    $c = VisitorContext::fromRequest(Request::create('/s/a?utm_source=wa&x=1', server: ['HTTP_USER_AGENT' => 'X']));

    expect($c->queryString)->toBe('utm_source=wa&x=1');
});
