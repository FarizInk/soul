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

    public int $backoff = 60;

    public int $timeout = 1800;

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

        $result = (new SummarizerService)->summarizeUrl($this->url);

        if ($result['success'] && ! empty($result['summary'])) {
            $note->update(['link_summarize' => $result['summary']]);
            Log::info('SummarizeLinkJob: summary generated', [
                'note_id' => $this->noteId,
                'url' => $this->url,
            ]);

            return;
        }

        // Soft failure (9router returned no result / timed out). Throw so Laravel
        // retries per $tries/$backoff; the notes:summarize-pending schedule will
        // re-dispatch if it still fails after all retries.
        $error = $result['error'] ?? 'Unknown error';

        Log::info('SummarizeLinkJob: no result, retrying', [
            'note_id' => $this->noteId,
            'url' => $this->url,
            'error' => $error,
        ]);

        throw new \RuntimeException("SummarizeLinkJob failed for note {$this->noteId}: {$error}");
    }
}
