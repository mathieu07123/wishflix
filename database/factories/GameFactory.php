<?php

namespace Database\Factories;

use App\Models\Game;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Game>
 */
class GameFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->unique()->randomElement([
                'God of War Ragnarök',
                'Fortnite',
                'Grand Theft Auto V',
                'Minecraft',
                'The Legend of Zelda: Breath of the Wild',
                'Hades',
                'Stardew Valley',
                'Dark Souls III',
                'Bloodborne',
                'Sekiro: Shadows Die Twice',
                'Horizon Zero Dawn',
                'Marvel\'s Spider-Man',
                'The Last of Us',
                'Mass Effect 2',
                'Assassin\'s Creed Odyssey',
                'Death Stranding',
                'Resident Evil 4',
                'Celeste',
                'Portal 2',
                'Doom Eternal',
                'Persona 5',
                'Baldur\'s Gate 3',
                'Disco Elysium',
                'Control',
            ]),
            'synopsis' => fake()->paragraph(),
            'release_year' => fake()->numberBetween(1995, 2026),
            'rating' => fake()->randomFloat(1, 1, 5),
            'playtime_hours' => fake()->numberBetween(5, 200),
            'cover_url' => '',
            'featured' => false,
            'status' => fake()->randomElement(['released', 'upcoming', 'early_access']),
            'category_id' => Category::factory(),
        ];
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'featured' => true,
        ]);
    }
}
