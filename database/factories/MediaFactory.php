<?php

namespace Database\Factories;

use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title'        => fake()->unique()->words(3, true),
            'type'         => fake()->randomElement(Media::TYPES),
            'genre'        => fake()->randomElement(['Action', 'Romance', 'Fantasy', 'Mystery', 'Adventure', 'Comedy']),
            'release_year' => fake()->numberBetween(1995, 2026),
            'rating'       => fake()->randomFloat(1, 5, 10),
            'creator'      => fake()->name(),
            'synopsis'     => fake()->sentence(),
            'is_available' => true,
        ];
    }
}
