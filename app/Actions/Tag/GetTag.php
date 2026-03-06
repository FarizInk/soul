<?php

namespace App\Actions\Tag;

use App\Models\Tag;

class GetTag
{
    /**
     * Get a single tag with relationships
     */
    public function execute(Tag $tag, bool $withNotes = false): Tag
    {
        if ($withNotes) {
            $tag->load(['notes']);
        }

        return $tag;
    }
}
