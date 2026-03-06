<?php

namespace App\Actions\Note;

use App\Models\Note;

class RestoreNote
{
    /**
     * Restore a soft deleted note
     */
    public function execute(string $noteId): Note
    {
        $note = Note::withTrashed()->findOrFail($noteId);
        $note->restore();

        return $note->load(['tags', 'files']);
    }
}
