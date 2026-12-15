<?php

namespace Database\Factories;

use App\Models\MissionLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MissionLog>
 */
class MissionLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nasaId = 'test-'.fake()->unique()->bothify('????-####');

        return [
            'user_id' => User::factory(),
            'nasa_id' => $nasaId,
            'title' => fake()->sentence(4),
            'thumb_url' => "https://images-assets.nasa.gov/image/{$nasaId}/{$nasaId}~thumb.jpg",
            'image_url' => "https://images-assets.nasa.gov/image/{$nasaId}/{$nasaId}~medium.jpg",
            'date_created' => fake()->date(),
            'chapter' => 'apollo',
            'note' => fake()->sentence(),
            'rating' => fake()->numberBetween(1, 5),
            'checked_at' => now(),
        ];
    }
}
