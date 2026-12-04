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
use Throwable;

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
            $note->update([
                'link_summarize' => $result['summary'],
                'link_summarize_failures' => 0,
            ]);
            Log::info('SummarizeLinkJob: summary generated', [
                'note_id' => $this->noteId,
                'url' => $this->url,
            ]);

            return;
        }

        // Soft failure (9router returned no result / timed out). Throw so Laravel
        // retries per $tries/$backoff; once every retry is spent, failed() bumps
        // the note's failure count and notes:summarize-pending re-dispatches only
        // while it is below SummarizePendingNotes::MAX_FAILURES.
        $error = $result['error'] ?? 'Unknown error';

        Log::info('SummarizeLinkJob: no result, retrying', [
            'note_id' => $this->noteId,
            'url' => $this->url,
            'error' => $error,
        ]);

        throw new \RuntimeException("SummarizeLinkJob failed for note {$this->noteId}: {$error}");
    }

    /**
     * All retries are spent: record it on the note so the pending-notes backstop
     * gives up on this link instead of re-queueing it every 15 minutes. Only the
     * counter column is touched (no updated_at bump).
     */
    public function failed(?Throwable $exception): void
    {
        Note::whereKey($this->noteId)
            ->where('link', $this->url)
            ->toBase()
            ->increment('link_summarize_failures');
    }
}
