<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SummarizerService
{
    private string $baseUrl;

    private string $apiKey;

    private string $llmModel;

    private ?string $fetchModel;

    private string $jinaReaderUrl;

    private ?string $jinaApiKey;

    // Character limit for chunking (approximately 100k chars = ~25k tokens)
    private const CHUNK_SIZE = 100000;

    // Overlap between chunks to maintain context
    private const CHUNK_OVERLAP = 1000;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.ninerouter.base_url'), '/');
        $this->apiKey = (string) config('services.ninerouter.api_key');
        $this->llmModel = (string) config('services.ninerouter.llm_model');
        $this->fetchModel = config('services.ninerouter.fetch_model') ?: null;
        $this->jinaReaderUrl = rtrim((string) config('services.jina.reader_url', 'https://r.jina.ai'), '/');
        $this->jinaApiKey = config('services.jina.api_key') ?: null;
    }

    /**
     * Summarize a URL: fetch the page text, then summarize it with the 9router LLM
     */
    public function summarizeUrl(string $url): array
    {
        // Validate URL
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return [
                'success' => false,
                'error' => 'Invalid URL format',
            ];
        }

        // Step 1: Fetch the page text (9router → Jina Reader → direct HTML)
        $content = $this->fetchContent($url);

        if (! $content) {
            return [
                'success' => false,
                'error' => 'Failed to fetch content from the URL',
            ];
        }

        // Step 2: Check if content needs chunking
        $contentLength = Str::length($content);

        if ($contentLength <= self::CHUNK_SIZE) {
            // Content is small enough, summarize directly
            $summary = $this->summarizeWithLLM($content);
        } else {
            // Content is too large, chunk and summarize
            $summary = $this->summarizeLargeContent($content);
        }

        if (! $summary) {
            return [
                'success' => false,
                'error' => 'Failed to generate summary',
            ];
        }

        return [
            'success' => true,
            'summary' => $summary,
            'content_length' => $contentLength,
            'url' => $url,
        ];
    }

    /**
     * Fetch the page text, trying each source in order until one returns text.
     */
    private function fetchContent(string $url): ?string
    {
        $sources = [
            '9router' => fn () => $this->fetchVia9router($url),
            'jina' => fn () => $this->fetchViaJina($url),
            'direct' => fn () => $this->fetchDirect($url),
        ];

        foreach ($sources as $name => $fetch) {
            try {
                $text = $fetch();
            } catch (\Throwable $e) {
                \Log::warning("Summarizer fetch via {$name} threw", ['url' => $url, 'message' => $e->getMessage()]);

                continue;
            }

            if (is_string($text) && trim($text) !== '') {
                return trim($text);
            }
        }

        return null;
    }

    /**
     * Fetch via 9router web fetch. Skipped unless a fetch model is configured.
     */
    private function fetchVia9router(string $url): ?string
    {
        if (! $this->fetchModel) {
            return null;
        }

        $response = Http::timeout(120)
            ->withToken($this->apiKey)
            ->post($this->baseUrl.'/v1/web/fetch', [
                'model' => $this->fetchModel,
                'url' => $url,
            ]);

        if (! $response->successful()) {
            \Log::warning('9router web fetch error', [
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 500),
            ]);

            return null;
        }

        // 9router returns the page text at content.text
        return $response->json('content.text');
    }

    /**
     * Fetch via Jina Reader directly (keyless works, rate-limited).
     */
    private function fetchViaJina(string $url): ?string
    {
        $request = Http::timeout(90)->acceptJson();

        if ($this->jinaApiKey) {
            $request = $request->withToken($this->jinaApiKey);
        }

        $response = $request->get($this->jinaReaderUrl.'/'.$url);

        if (! $response->successful()) {
            \Log::warning('Jina Reader fetch error', [
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 500),
            ]);

            return null;
        }

        $content = $response->json('data.content');
        $title = $response->json('data.title');

        if (! is_string($content) || trim($content) === '') {
            return null;
        }

        return $title ? "# {$title}\n\n{$content}" : $content;
    }

    /**
     * Last resort: download the HTML ourselves and strip it to readable text.
     * Refuses hosts that resolve to private/reserved addresses (no SSRF into
     * the server's own network).
     */
    private function fetchDirect(string $url): ?string
    {
        $host = parse_url($url, PHP_URL_HOST);
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        if (! $host || ! in_array($scheme, ['http', 'https'], true) || ! $this->isPublicHost($host)) {
            return null;
        }

        $response = Http::timeout(30)
            ->withoutRedirecting()
            ->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (compatible; SoulSummarizer/1.0)',
                'Accept' => 'text/html,application/xhtml+xml,text/plain;q=0.9',
            ])
            ->get($url);

        if (! $response->successful()) {
            \Log::warning('Direct fetch error', ['url' => $url, 'status' => $response->status()]);

            return null;
        }

        $contentType = strtolower((string) $response->header('Content-Type'));

        if (str_contains($contentType, 'text/plain')) {
            return $response->body();
        }

        if (! str_contains($contentType, 'html')) {
            return null;
        }

        return $this->htmlToText($response->body());
    }

    private function isPublicHost(string $host): bool
    {
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);

        if ($ips === []) {
            return false;
        }

        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }

    private function htmlToText(string $html): ?string
    {
        $dom = new \DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new \DOMXPath($dom);

        foreach ($xpath->query('//script|//style|//noscript|//svg|//nav|//header|//footer|//aside|//form|//iframe') as $node) {
            $node->parentNode?->removeChild($node);
        }

        // Keep block boundaries, otherwise textContent glues paragraphs together.
        foreach ($xpath->query('//p|//div|//li|//br|//tr|//h1|//h2|//h3|//h4|//h5|//h6|//section|//blockquote|//pre') as $node) {
            $node->appendChild($dom->createTextNode("\n"));
        }

        $title = trim((string) $xpath->evaluate('string(//title)'));
        $root = $xpath->query('//article')->item(0)
            ?? $xpath->query('//main')->item(0)
            ?? $xpath->query('//body')->item(0);

        if (! $root) {
            return null;
        }

        $text = preg_replace('/[ \t\x{00A0}]+/u', ' ', $root->textContent);
        $text = preg_replace('/\s*\n\s*/', "\n", (string) $text);
        $text = trim((string) $text);

        if ($text === '') {
            return null;
        }

        return $title !== '' ? "# {$title}\n\n{$text}" : $text;
    }

    /**
     * Summarize content using 9router LLM
     */
    private function summarizeWithLLM(string $content, ?string $customPrompt = null): ?string
    {
        try {
            $prompt = $customPrompt ?? $this->getDefaultPrompt();

            $response = Http::timeout(300)
                ->withToken($this->apiKey)
                ->post($this->baseUrl.'/v1/chat/completions', [
                    'model' => $this->llmModel,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => $prompt,
                        ],
                        [
                            'role' => 'user',
                            'content' => "--- CONTENT START ---\n\n{$content}\n\n--- CONTENT END ---",
                        ],
                    ],
                    'temperature' => 0.7,
                    'max_tokens' => 8192,
                    // 9router streams by default; for Ollama models a streamed
                    // request fails and puts the provider into cooldown.
                    'stream' => false,
                ]);

            if (! $response->successful()) {
                \Log::error('9router LLM error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return null;
            }

            $data = $this->parseChatResponse($response);

            // Extract the summary from OpenAI-compatible response.
            // Some providers expose reasoning in a separate field; fall back to it
            // when content is empty (common with reasoning models that exhaust tokens).
            $message = $data['choices'][0]['message'] ?? [];
            $text = $message['content'] ?? $message['reasoning_content'] ?? null;

            if (! $text) {
                \Log::error('9router LLM: No text in response', ['data' => $data]);

                return null;
            }

            return $this->cleanSummary($text);
        } catch (\Exception $e) {
            \Log::error('9router LLM exception', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return null;
        }
    }

    /**
     * Parse the chat completion response.
     * 9router appends an SSE `data: [DONE]` frame after the JSON body even for
     * non-streaming requests, which breaks naive json_decode. Extract the first
     * JSON object from the body so the trailing marker is ignored.
     *
     * @return array<string,mixed>|null
     */
    private function parseChatResponse($response): ?array
    {
        $body = $response->body();

        // Fast path: try parsing the whole body first.
        $data = json_decode($body, true);
        if (is_array($data)) {
            return $data;
        }

        // Fall back to the first JSON object (cuts off any trailing SSE frames).
        if (preg_match('/\{.*\}/s', $body, $matches)) {
            $data = json_decode($matches[0], true);

            return is_array($data) ? $data : null;
        }

        return null;
    }

    /**
     * Summarize large content by chunking
     */
    private function summarizeLargeContent(string $content): ?string
    {
        // Split content into chunks
        $chunks = $this->chunkContent($content);

        // Summarize each chunk
        $chunkSummaries = [];
        foreach ($chunks as $index => $chunk) {
            $chunkPrompt = 'You are summarizing part '.($index + 1).' of '.count($chunks).' of a larger document. '.
                          'Provide a concise summary of this part, focusing on the key points. '.
                          'Keep it brief as these summaries will be combined later.';

            $summary = $this->summarizeWithLLM($chunk, $chunkPrompt);

            if (! $summary) {
                return null;
            }

            $chunkSummaries[] = $summary;
        }

        // Combine all chunk summaries
        $combinedSummaries = implode("\n\n", $chunkSummaries);

        // Final summary of the combined summaries
        $finalPrompt = 'You are given summaries of different parts of a document. '.
                      'Create a comprehensive, well-structured final summary that synthesizes all the key points. '.
                      'Organize the information logically and remove any redundancies.';

        return $this->summarizeWithLLM($combinedSummaries, $finalPrompt);
    }

    /**
     * Split content into chunks
     */
    private function chunkContent(string $content): array
    {
        $chunks = [];
        $contentLength = Str::length($content);
        $position = 0;

        while ($position < $contentLength) {
            $chunkEnd = $position + self::CHUNK_SIZE;

            // Try to break at a sentence or paragraph boundary
            if ($chunkEnd < $contentLength) {
                // Look for sentence endings (. ! ?) with following space or newline
                $breakPoint = $this->findBreakPoint($content, $chunkEnd, 500);

                if ($breakPoint !== null) {
                    $chunkEnd = $breakPoint;
                }
            }

            $chunk = Str::substr($content, $position, $chunkEnd - $position);
            $chunks[] = $chunk;

            // Move position with overlap to maintain context
            $position = $chunkEnd - self::CHUNK_OVERLAP;
            if ($position < 0) {
                $position = 0;
            }
        }

        return $chunks;
    }

    /**
     * Find a good break point near the target position
     */
    private function findBreakPoint(string $content, int $targetPosition, int $lookbehind = 500): ?int
    {
        $start = max(0, $targetPosition - $lookbehind);
        $searchContent = Str::substr($content, $start, $lookbehind);

        // Look for sentence endings with following space or newline
        if (preg_match('/[.!?]\s+(?=[A-Z]|$)/', $searchContent, $matches, PREG_OFFSET_CAPTURE)) {
            return $start + $matches[0][1] + strlen($matches[0][0]);
        }

        // Look for double newlines (paragraph breaks)
        if (preg_match('/\n\n/', $searchContent, $matches, PREG_OFFSET_CAPTURE)) {
            return $start + $matches[0][1] + strlen($matches[0][0]);
        }

        // Look for single newlines
        if (preg_match('/\n/', $searchContent, $matches, PREG_OFFSET_CAPTURE)) {
            return $start + $matches[0][1] + strlen($matches[0][0]);
        }

        return null;
    }

    /**
     * Get the default summarization prompt
     */
    private function getDefaultPrompt(): string
    {
        return <<<'PROMPT'
You are an expert content summarizer. Your task is to create a clear, concise, and well-structured summary of the provided content.

Follow these guidelines:
1. Identify the main topic and purpose of the content
2. Extract key points, insights, and important details
3. Organize the information logically with bullet points
4. Maintain the original meaning and tone
5. Use clear and concise language
6. If the content contains actionable information, highlight it

IMPORTANT: Start directly with your summary. Do NOT use headers like "## Summary", "## Key Points", etc. Just provide the summary content in a clean, readable format with bullet points.

Begin with a 2-3 sentence overview, then list key points with bullets.
PROMPT;
    }

    /**
     * Clean up the summary text
     */
    private function cleanSummary(string $summary): string
    {
        // Remove markdown formatting
        $summary = preg_replace('/\*\*(.*?)\*\*/s', '$1', $summary); // **bold**
        $summary = preg_replace('/\*(.*?)\*/s', '$1', $summary);  // *italic*
        $summary = preg_replace('/#{1,6}\s+(.*)/', '$1', $summary);  // ## headers
        $summary = preg_replace('/`{1,3}([^`]*)`{1,3}/', '$1', $summary);  // `code`
        $summary = preg_replace('/\[(.*?)\]\((.*?)\)/s', '$1 ($2)', $summary);  // [text](url)
        $summary = str_replace(['[', ']'], '', $summary); // leftover brackets

        // Remove common AI-generated headers (fallback)
        $summary = preg_replace('/^(Summary|Key Points|Important Details|Conclusion|Takeaways|Overview|Main Points):?\s*$/mi', '', $summary);

        // Remove excessive whitespace (but preserve newlines)
        $summary = preg_replace('/[ \t]+/', ' ', $summary);

        // Remove common AI artifacts
        $summary = str_replace(['```', '****'], '', $summary);

        // Clean up bullet points (convert * to -)
        $summary = preg_replace('/^\*\s+/m', '- ', $summary);

        // Clean up multiple consecutive dashes
        $summary = preg_replace('/-{3,}/', '', $summary);

        // Remove lines that are just symbols
        $summary = preg_replace('/^[\s\-*=]+$/m', '', $summary);

        // Trim each line
        $lines = explode("\n", $summary);
        $lines = array_map('trim', $lines);
        $summary = implode("\n", $lines);

        // Remove empty lines
        $summary = preg_replace('/\n{3,}/', "\n\n", $summary);

        // Final trim
        $summary = trim($summary);

        return $summary;
    }
}
