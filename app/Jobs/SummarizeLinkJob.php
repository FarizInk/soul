<?php

namespace App\Jobs;

use App\Models\Note;
use App\Services\SummarizerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SummarizeLinkJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 30;

    public int $timeout = 120;

    public function __construct(
        public string $noteId,
        public string $url
    ) {}

    public function handle(): void
    {
        $note = Note::find($this->noteId);

        if (! $note) {
            Log::warning('SummarizeLinkJob: Note not found', ['note_id' => $this->noteId]);

            return;
        }

        try {
            $summarizer = new SummarizerService;
            $result = $summarizer->summarizeUrl($this->url);

            if ($result['success'] && ! empty($result['summary'])) {
                $note->update(['link_summarize' => $result['summary']]);
            } else {
                Log::info('SummarizeLinkJob: Summarization returned no result', [
                    'note_id' => $this->noteId,
                    'url' => $this->url,
                    'error' => $result['error'] ?? 'Unknown error',
                ]);
            }
        } catch (\Exception $e) {
            Log::error('SummarizeLinkJob: Failed to summarize', [
                'note_id' => $this->noteId,
                'url' => $this->url,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
