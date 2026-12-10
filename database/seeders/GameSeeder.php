<?php

namespace Database\Seeders;

use App\Models\Game;
use App\Models\Genre;
use App\Services\IgdbGameService;
use Illuminate\Database\Seeder;

class GameSeeder extends Seeder
{
    public function run(): void
    {
        $igdb = app(IgdbGameService::class);

        foreach ($igdb->getGenres() as $genreName) {
            Genre::firstOrCreate(['name' => $genreName]);
        }

        foreach ($igdb->fetchTopRatedGames(1000) as $gameData) {
            Game::updateOrCreate(
                ['slug' => $gameData['slug']],
                $gameData,
            );
        }
    }
}
