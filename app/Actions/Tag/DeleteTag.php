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

        // Clean up relations left over from the removed Events feature
        $tag->taggableRelations()->where('related_type', 'event')->delete();

        // Delete the tag
        $tag->delete();
    }
}
