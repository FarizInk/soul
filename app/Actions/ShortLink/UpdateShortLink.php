<?php

namespace App\Actions\ShortLink;

use App\Models\ShortLink;

class UpdateShortLink
{
    /** @param  array<string, mixed>  $data */
    public function execute(ShortLink $link, array $data): ShortLink
    {
        if (isset($data['slug'])) {
            $data['slug'] = strtolower($data['slug']);
        }

        $link->update($data);

        return $link->refresh();
    }
}
