<?php

namespace App\Actions\ShortLink;

use App\Models\ShortLink;

class CreateShortLink
{
    /** Lowercase letters and digits without the look-alikes 0, o, 1 and l. */
    public const ALPHABET = 'abcdefghijkmnpqrstuvwxyz23456789';

    public const RANDOM_LENGTH = 6;

    /**
     * @param  array{destination_url: string, slug?: ?string, title?: ?string, expires_at?: mixed, is_active?: bool}  $data
     */
    public function execute(array $data): ShortLink
    {
        $slug = isset($data['slug']) && $data['slug'] !== '' ? strtolower($data['slug']) : null;

        if ($slug === null) {
            do {
                $slug = self::randomSlug();
            } while (ShortLink::where('slug', $slug)->exists());
        }

        return ShortLink::create([...$data, 'slug' => $slug]);
    }

    public static function randomSlug(): string
    {
        $max = strlen(self::ALPHABET) - 1;
        $slug = '';

        for ($i = 0; $i < self::RANDOM_LENGTH; $i++) {
            $slug .= self::ALPHABET[random_int(0, $max)];
        }

        return $slug;
    }
}
