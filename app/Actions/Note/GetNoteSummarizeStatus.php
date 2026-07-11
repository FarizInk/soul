<?php

namespace App\Actions\Note;

use App\Models\Note;
use Illuminate\Support\Facades\DB;

class GetNoteSummarizeStatus
{
    /**
     * Determine the summarization status of a note's link.
     *
     * @return string|null  'pending' | 'idle' | 'done' | null
     */
    public function execute(Note $note): ?string
    {
        if (! $note->link) {
            return null;
        }

        if ($note->link_summarize) {
            return 'done';
        }

        $hasQueuedJob = DB::table('jobs')
            ->where('payload', 'like', '%SummarizeLinkJob%')
            ->where('payload', 'like', '%'.$note->id.'%')
            ->exists();

        return $hasQueuedJob ? 'pending' : 'idle';
    }
}
