<?php

namespace Database\Factories;

use App\Models\Album;
use App\Models\AlbumPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AlbumPhoto>
 */
class AlbumPhotoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'album_id' => Album::factory(),
            'image' => 'albums/'.fake()->uuid().'.jpg',
            'caption' => fake()->sentence(),
            'sort' => 0,
        ];
    }

    public function youtube(): static
    {
        return $this->state(fn (): array => [
            'image' => null,
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]);
    }

    public function video(): static
    {
        return $this->state(fn (): array => [
            'image' => 'albums/'.fake()->uuid().'.mp4',
        ]);
    }
}
