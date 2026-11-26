<?php

namespace App\Actions\ShortLink;

use App\Models\ShortLink;

class ResolveShortLink
{
    /** The live link for a slug (any case), or null when missing, inactive or expired. */
    public function execute(string $slug): ?ShortLink
    {
        $link = ShortLink::where('slug', strtolower($slug))->first();

        return $link?->isLive() ? $link : null;
    }
}
