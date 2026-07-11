<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SummarizerService
{
    private string $baseUrl;

    private string $apiKey;

    private string $llmModel;

    private string $fetchModel;

    // Character limit for chunking (approximately 100k chars = ~25k tokens)
    private const CHUNK_SIZE = 100000;

    // Overlap between chunks to maintain context
    private const CHUNK_OVERLAP = 1000;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.ninerouter.base_url'), '/');
        $this->apiKey = (string) config('services.ninerouter.api_key');
        $this->llmModel = (string) config('services.ninerouter.llm_model');
        $this->fetchModel = (string) config('services.ninerouter.fetch_model');
    }

    /**
     * Summarize a URL using 9router (web fetch + LLM)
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

        // Step 1: Fetch content via 9router web fetch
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
     * Fetch content via 9router web fetch
     */
    private function fetchContent(string $url): ?string
    {
        try {
            $response = Http::timeout(300)
                ->withToken($this->apiKey)
                ->post($this->baseUrl.'/v1/web/fetch', [
                    'model' => $this->fetchModel,
                    'url' => $url,
                ]);

            if (! $response->successful()) {
                \Log::error('9router web fetch error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return null;
            }

            $data = $response->json();

            // 9router returns the page text at content.text
            return $data['content']['text'] ?? null;
        } catch (\Exception $e) {
            \Log::error('9router web fetch exception', [
                'message' => $e->getMessage(),
            ]);

            return null;
        }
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
