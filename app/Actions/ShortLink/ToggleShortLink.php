<?php

namespace App\Actions\ShortLink;

use App\Models\ShortLink;

class ToggleShortLink
{
    public function execute(ShortLink $link): ShortLink
    {
        $link->update(['is_active' => ! $link->is_active]);

        return $link;
    }
}
