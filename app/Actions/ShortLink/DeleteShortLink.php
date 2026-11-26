<?php

namespace App\Actions\ShortLink;

use App\Models\ShortLink;

class DeleteShortLink
{
    /** Hard delete; clicks go with it (FK cascade). */
    public function execute(ShortLink $link): void
    {
        $link->delete();
    }
}
