<?php

namespace App\Actions\Tag;

use App\Models\Tag;

class DeleteTag
{
    /**
     * Delete a tag and detach relationships
     */
    public function execute(Tag $tag): void
    {
        // Detach from notes
        $tag->notes()->detach();

        // Detach from events
        $tag->events()->detach();

        // Delete the tag
        $tag->delete();
    }
}
