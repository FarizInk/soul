<?php

namespace App\Actions\Note;

use App\Models\Note;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class GetNote
{
    /**
     * Get a single note with relationships
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     * @throws AccessDeniedHttpException
     */
    public function execute(Note $note, ?\App\Models\User $user = null): Note
    {
        // Access Control: Unauthenticated users can only access public notes
        if ($user === null && ! $note->is_public) {
            throw new AccessDeniedHttpException('This note is not public. Authentication required.');
        }

        return $note->load(['tags', 'files']);
    }
}
