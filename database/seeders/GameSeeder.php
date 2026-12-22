<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Game;
use App\Models\Platform;
use Illuminate\Database\Seeder;

class GameSeeder extends Seeder
{
    public function run(): void
    {
        // Catégories : 1 RPG, 2 Action, 3 Aventure, 4 Stratégie
        // Plateformes : 1 PC, 2 PS5, 3 Xbox, 4 Switch

        $game = Game::create([
            'title' => 'The Witcher 3',
            'synopsis' => 'Incarnez Geralt de Riv, un chasseur de monstres professionnel, dans un monde ouvert fantastique.',
            'release_year' => 2015,
            'rating' => 4.8,
            'playtime_hours' => 100,
            'cover_url' => '/images/TheWitcher3.jpg',
            'status' => 'released',
            'category_id' => 1,
        ]);
        $game->platforms()->attach([1, 2, 3]);

        $game = Game::create([
            'title' => 'Elden Ring',
            'synopsis' => "Un RPG d'action en monde ouvert développé par FromSoftware et George R.R. Martin.",
            'release_year' => 2022,
            'rating' => 4.9,
            'playtime_hours' => 80,
            'cover_url' => '/images/EldenRing.jpg',
            'status' => 'released',
            'category_id' => 2,
        ]);
        $game->platforms()->attach([1, 2, 3]);

        $game = Game::create([
            'title' => 'Cyberpunk 2077',
            'synopsis' => 'Plongez dans Night City, une mégalopole obsédée par le pouvoir, le glamour et les modifications corporelles.',
            'release_year' => 2020,
            'rating' => 4.5,
            'playtime_hours' => 60,
            'cover_url' => '/images/Cyberpunk2077.jpg',
            'status' => 'released',
            'category_id' => 1,
        ]);
        $game->platforms()->attach([1, 2, 3]);

        $game = Game::create([
            'title' => 'Red Dead Redemption 2',
            'synopsis' => "L'épopée de hors-la-loi Arthur Morgan et de la bande de Dutch van der Linde.",
            'release_year' => 2018,
            'rating' => 4.7,
            'playtime_hours' => 70,
            'cover_url' => '/images/RedDeadRedemption.jpg',
            'status' => 'released',
            'category_id' => 3,
        ]);
        $game->platforms()->attach([1, 2, 3]);

        $game = Game::create([
            'title' => 'Civilization VI',
            'synopsis' => "Bâtissez un empire qui résistera à l'épreuve du temps, de l'âge de pierre à l'ère de l'information.",
            'release_year' => 2016,
            'rating' => 4.3,
            'playtime_hours' => 120,
            'cover_url' => '/images/CivilizationVI.jpg',
            'status' => 'released',
            'category_id' => 4,
        ]);
        $game->platforms()->attach([1, 4]);

        $game = Game::create([
            'title' => 'Hollow Knight',
            'synopsis' => "Explorez un royaume d'insectes en ruine dans ce metroidvania exigeant et magnifique.",
            'release_year' => 2017,
            'rating' => 4.6,
            'playtime_hours' => 40,
            'cover_url' => '/images/HollowKnight.jpg',
            'status' => 'released',
            'category_id' => 2,
        ]);
        $game->platforms()->attach([1, 4]);

        // Jeux générés par la factory : environ 20, dont un à la une
        $platforms = Platform::all();

        Game::factory()
            ->count(19)
            ->recycle(Category::all())
            ->create()
            ->each(fn ($game) => $game->platforms()->attach(
                $platforms->random(rand(1, 3))->pluck('id')
            ));

        Game::factory()
            ->featured()
            ->recycle(Category::all())
            ->create()
            ->platforms()->attach($platforms->random(rand(1, 3))->pluck('id'));
    }
}
