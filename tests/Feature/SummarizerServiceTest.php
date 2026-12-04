<?php

use App\Services\SummarizerService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'services.ninerouter.base_url' => 'https://router.test',
        'services.ninerouter.api_key' => 'router-key',
        'services.ninerouter.llm_model' => 'ollama/glm-5.3-flash',
        'services.ninerouter.fetch_model' => null,
        'services.jina.reader_url' => 'https://reader.test',
        'services.jina.api_key' => null,
    ]);

    Http::preventStrayRequests();
});

function chatReply(string $text): array
{
    return ['choices' => [['message' => ['role' => 'assistant', 'content' => $text]]]];
}

test('it fetches via Jina Reader and summarizes with a non-streaming chat request', function () {
    Http::fake([
        'reader.test/*' => Http::response(['code' => 200, 'data' => ['title' => 'Hello', 'content' => 'Body text']]),
        'router.test/v1/chat/completions' => Http::response(chatReply('A short summary.')),
    ]);

    $result = (new SummarizerService)->summarizeUrl('https://example.com/post');

    expect($result['success'])->toBeTrue()
        ->and($result['summary'])->toBe('A short summary.');

    Http::assertSent(fn (Request $r) => $r->url() === 'https://reader.test/https://example.com/post'
        && ! $r->hasHeader('Authorization'));

    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/v1/chat/completions')
        && $r['model'] === 'ollama/glm-5.3-flash'
        && $r['stream'] === false
        && str_contains($r['messages'][1]['content'], "# Hello\n\nBody text"));

    Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '/v1/web/fetch'));
});

test('it uses 9router web fetch first when a fetch model is configured', function () {
    config(['services.ninerouter.fetch_model' => 'fetch-combo']);

    Http::fake([
        'router.test/v1/web/fetch' => Http::response(['content' => ['text' => 'Router text']]),
        'router.test/v1/chat/completions' => Http::response(chatReply('Summary.')),
    ]);

    expect((new SummarizerService)->summarizeUrl('https://example.com')['success'])->toBeTrue();

    Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'reader.test'));
});

test('it falls back to Jina when 9router web fetch fails', function () {
    config(['services.ninerouter.fetch_model' => 'fetch-combo']);

    Http::fake([
        'router.test/v1/web/fetch' => Http::response('error code: 502', 502),
        'reader.test/*' => Http::response(['code' => 200, 'data' => ['content' => 'Jina text']]),
        'router.test/v1/chat/completions' => Http::response(chatReply('Summary.')),
    ]);

    expect((new SummarizerService)->summarizeUrl('https://example.com')['success'])->toBeTrue();

    Http::assertSent(fn (Request $r) => str_contains($r->url(), 'reader.test'));
});

test('it falls back to a direct HTML fetch when Jina fails', function () {
    Http::fake([
        'reader.test/*' => Http::response(['code' => 402, 'name' => 'InsufficientBalanceError'], 402),
        'http://93.184.215.14/*' => Http::response(
            '<html><head><title>Page</title><script>var x = 1;</script></head><body><nav>Menu</nav><article><p>Real   article</p><p>text</p></article></body></html>',
            200,
            ['Content-Type' => 'text/html; charset=utf-8'],
        ),
        'router.test/v1/chat/completions' => Http::response(chatReply('Summary.')),
    ]);

    expect((new SummarizerService)->summarizeUrl('http://93.184.215.14/post')['success'])->toBeTrue();

    Http::assertSent(function (Request $r) {
        if (! str_ends_with($r->url(), '/v1/chat/completions')) {
            return false;
        }

        $content = $r['messages'][1]['content'];

        return str_contains($content, "# Page\n\nReal article\ntext")
            && ! str_contains($content, 'Menu')
            && ! str_contains($content, 'var x');
    });
});

test('the direct fetch refuses private addresses', function () {
    Http::fake([
        'reader.test/*' => Http::response('down', 503),
    ]);

    $result = (new SummarizerService)->summarizeUrl('http://127.0.0.1/admin');

    expect($result['success'])->toBeFalse()
        ->and($result['error'])->toBe('Failed to fetch content from the URL');

    Http::assertSentCount(1);
});
