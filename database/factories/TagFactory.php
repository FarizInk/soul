<?php

namespace Database\Factories;

use App\Models\Tag;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Tag>
 */
class TagFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        $word = fake()->unique()->word();

        return [
            'id' => Str::uuid()->toString(),
            'tag' => $word,
            'name' => fake()->word(),
            'color' => fake()->optional()->hexColor(),
        ];
    }
}
