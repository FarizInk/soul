<?php

namespace App\Actions\Tag;

use App\Models\Tag;
use Illuminate\Support\Str;

class CreateTag
{
    /**
     * Create a new tag
     */
    public function execute(array $validated): Tag
    {
        return Tag::query()->create([
            'id' => Str::uuid()->toString(),
            'tag' => $validated['tag'],
            'name' => $validated['name'] ?? null,
            'color' => $validated['color'] ?? null,
        ]);
    }
}
