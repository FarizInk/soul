<?php

namespace Database\Factories;

use App\Models\Note;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Note>
 */
class NoteFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'id' => Str::uuid()->toString(),
            'name' => fake()->sentence(3),
            'link' => fake()->optional(30)->url(),
            'description' => fake()->optional(30)->text(),
            'is_public' => fake()->boolean(),
            'is_favorite' => fake()->boolean(20),
        ];
    }
}
