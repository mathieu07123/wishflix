<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class GameController extends Controller
{
    private array $games = [
        1 => [
            'title' => 'GTA VI',
            'synopsis' => "Retournez à Vice City dans l'épisode le plus attendu de la série de Rockstar Games, entre crime, ambition et soleil de plomb.",
            'release_year' => 2026,
            'rating' => 5,
            'category' => 'Action',
            'platforms' => ['PS5', 'Xbox'],
            'cover_url' => 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQLMe0aAgotcVWw7fEPrh0qr0zi8WlG6enfCmMPqCYDCYUwnM2_ErduWL8&s=10',
        ],
        2 => [
            'title' => 'FIFA 17',
            'synopsis' => "Vivez le football comme jamais avec le mode Aventure « The Journey » et le moteur Frostbite.",
            'release_year' => 2016,
            'rating' => 5,
            'category' => 'Sport',
            'platforms' => ['PC', 'PS4', 'Xbox'],
            'cover_url' => 'https://upload.wikimedia.org/wikipedia/en/0/08/FIFA_17_cover.jpeg?utm_source=en.wikipedia.org&utm_campaign=index&utm_content=original',
        ],
        3 => [
            'title' => 'Fortnite',
            'synopsis' => "Un battle royale gratuit où 100 joueurs s'affrontent, construisent et survivent jusqu'au dernier.",
            'release_year' => 2017,
            'rating' => 5,
            'category' => 'Battle Royale',
            'platforms' => ['PC', 'PS5', 'Xbox', 'Switch'],
            'cover_url' => 'https://sm.ign.com/ign_fr/game/f/fortnite/fortnite_sw5m.jpg',
        ],
        4 => [
            'title' => 'Candy Crush Soda Saga',
            'synopsis' => 'Explosez le plus de bonbon au sodaaaaa',
            'release_year' => 2014,
            'rating' => 4.3,
            'category' => 'RPG',
            'platforms' => ['Xbox', 'PS5'],
            'cover_url' => 'https://i.pinimg.com/564x/c8/11/a6/c811a6fbb2ea4ef675e0d9f385e0f477.jpg',
        ],
    ];

    public function index()
    {
        $featuredId = 1;

        return view('home', [
            'games' => $this->games,
            'featuredId' => $featuredId,
            'featured' => $this->games[$featuredId],
        ]);
    }

    public function wishlist()
    {
        // Contenu statique en attendant les vraies données utilisateur (S6)
        $wishlist = array_intersect_key($this->games, array_flip([1, 3, 4]));

        return view('wishlist', ['games' => $wishlist]);
    }

    public function show(int $id)
    {
        abort_unless(isset($this->games[$id]), 404);

        return view('game-detail', ['game' => $this->games[$id], 'id' => $id]);
    }
}
