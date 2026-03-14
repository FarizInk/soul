<?php

namespace App\Actions\Note;

use App\Models\Note;
use App\Services\SummarizerService;
use Illuminate\Support\Facades\Log;

class RegenerateNoteSummarize
{
    /**
     * Regenerate link_summarize for a note
     */
    public function execute(Note $note): Note
    {
        if (! $note->link) {
            return $note;
        }

        // Set to null first (in case generation fails)
        $note->link_summarize = null;
        $note->save();

        // Generate new summary using SummarizerService
        try {
            $summarizer = new SummarizerService;
            $result = $summarizer->summarizeUrl($note->link);

            if ($result['success'] && ! empty($result['summary'])) {
                $note->link_summarize = $result['summary'];
                $note->save();
            }
        } catch (\Exception $e) {
            Log::error('Failed to regenerate link summarize', [
                'note_id' => $note->id,
                'url' => $note->link,
                'error' => $e->getMessage(),
            ]);
        }

        return $note->load(['tags', 'files']);
    }
}
