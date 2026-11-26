<?php

namespace App\Actions\ShortLink;

class BuildDestinationUrl
{
    /**
     * Merge the short link's raw incoming query string (UTM params, fbclid…) into the
     * destination. Works on the raw strings so neither side is re-encoded: the
     * destination's own pairs stay byte for byte, except keys the incoming query
     * also sets — there the incoming value wins. The fragment is kept.
     */
    public function execute(string $destination, ?string $incomingQuery): string
    {
        $incoming = $this->pairs((string) $incomingQuery);

        if ($incoming === []) {
            return $destination;
        }

        [$withoutFragment, $fragment] = array_pad(explode('#', $destination, 2), 2, null);
        [$base, $query] = array_pad(explode('?', $withoutFragment, 2), 2, null);

        $incomingKeys = array_flip(array_map($this->key(...), $incoming));
        $kept = array_filter($this->pairs((string) $query), fn (string $pair) => ! isset($incomingKeys[$this->key($pair)]));

        return $base.'?'.implode('&', [...$kept, ...$incoming]).($fragment !== null ? '#'.$fragment : '');
    }

    /** @return list<string> */
    private function pairs(string $query): array
    {
        return array_values(array_filter(explode('&', $query), fn (string $pair) => $pair !== ''));
    }

    private function key(string $pair): string
    {
        return urldecode(explode('=', $pair, 2)[0]);
    }
}
