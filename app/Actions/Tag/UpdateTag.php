<?php

namespace App\Actions\Tag;

use App\Models\Tag;

class UpdateTag
{
    /**
     * Update an existing tag
     */
    public function execute(Tag $tag, array $validated): Tag
    {
        // Filter out null values for partial updates
        $data = array_filter($validated, fn ($value) => $value !== null);

        $tag->update($data);

        return $tag->fresh();
    }
}
