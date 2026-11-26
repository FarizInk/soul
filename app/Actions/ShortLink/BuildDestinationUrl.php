<?php

namespace App\Actions\ShortLink;

use Illuminate\Support\Uri;

class BuildDestinationUrl
{
    /**
     * Merge the short link's incoming query (e.g. UTM params) into the destination.
     * The destination's own params are kept; on a clash the incoming value wins.
     *
     * @param  array<string, mixed>  $incomingQuery
     */
    public function execute(string $destination, array $incomingQuery): string
    {
        if ($incomingQuery === []) {
            return $destination;
        }

        return Uri::of($destination)->withQuery($incomingQuery)->value();
    }
}
