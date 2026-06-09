<?php

namespace App\Actions\Note;

use App\Models\Note;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class GetNote
{
    /**
     * Get a single note with relationships
     *
     * @throws ModelNotFoundException
     * @throws AccessDeniedHttpException
     */
    public function execute(Note $note, ?User $user = null): Note
    {
        // Access Control: Unauthenticated users can only access public notes
        if ($user === null && ! $note->is_public) {
            throw new AccessDeniedHttpException('This note is not public. Authentication required.');
        }

        return $note->load(['tags', 'files']);
    }
}
