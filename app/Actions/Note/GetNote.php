<?php

namespace App\Actions\Note;

use App\Models\Note;

class GetNote
{
    /**
     * Get a single note with relationships
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException
     */
    public function execute(Note $note, ?\App\Models\User $user = null): Note
    {
        $isAdmin = $user && $user->is_admin;

        // Access Control: Non-admin users can only access public notes
        if (! $isAdmin && ! $note->is_public) {
            throw \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException::withStatus(
                403,
                'This note is not public. Admin access required.'
            );
        }

        return $note->load(['tags', 'files']);
    }
}
