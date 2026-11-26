<?php

namespace Database\Factories;

use App\Actions\ShortLink\CreateShortLink;
use App\Models\ShortLink;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShortLink>
 */
class ShortLinkFactory extends Factory
{
    public function definition(): array
    {
        return [
            'slug' => CreateShortLink::randomSlug(),
            'destination_url' => fake()->url(),
            'title' => fake()->optional()->sentence(3),
            'is_active' => true,
        ];
    }
}
