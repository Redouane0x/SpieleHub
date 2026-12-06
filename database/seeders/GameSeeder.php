<?php

namespace Database\Seeders;

use App\Models\Game;
use App\Services\IgdbGameService;
use Illuminate\Database\Seeder;

class GameSeeder extends Seeder
{
    public function run(): void
    {
        $games = app(IgdbGameService::class)->fetchTopRatedGames(30);

        foreach ($games as $gameData) {
            Game::updateOrCreate(
                ['slug' => $gameData['slug']],
                $gameData,
            );
        }
    }
}
