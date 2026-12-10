<?php

namespace Database\Seeders;

use App\Models\Game;
use App\Models\Hype;
use App\Models\Rating;
use App\Models\Review;
use App\Models\User;
use App\Services\IgdbGameService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class XababSeeder extends Seeder
{
    public function run(): void
    {
        $xabab = User::firstOrCreate(
            ['name' => 'Xabab'],
            [
                'email' => 'xabab@spielehub.test',
                'password' => Hash::make('password'),
            ],
        );

        $xabab->ratings()->delete();
        $xabab->reviews()->delete();

        $igdb = app(IgdbGameService::class);

        $entries = [
            [
                'slug' => 'roblox',
                'score' => 1,
                'title' => 'Pas un vrai jeu',
                'content' => "Roblox c'est pas un jeu, c'est une plateforme de jeux.",
                'contains_spoilers' => false,
            ],
            [
                'slug' => 'grand-theft-auto-vi',
                'score' => 4,
                'title' => 'Très bon mais la fin...',
                'content' => 'Super jeu dans l’ensemble, mais dommage la fin quand les 2 sont morts.',
                'contains_spoilers' => true,
            ],
            [
                'slug' => 'the-legend-of-zelda-ocarina-of-time--1',
                'score' => 5,
                'title' => 'Un jeu mythique',
                'content' => 'Un classique absolu du jeu vidéo. Des donjons cultes, une bande-son inoubliable et une aventure qui traverse les générations.',
                'contains_spoilers' => false,
            ],
        ];

        foreach ($entries as $entry) {
            $game = Game::where('slug', $entry['slug'])->first()
                ?? $igdb->findOrCreateBySlug($entry['slug']);

            if (!$game) {
                continue;
            }

            Rating::updateOrCreate(
                ['user_id' => $xabab->id, 'game_id' => $game->id],
                ['score' => $entry['score']],
            );

            Review::updateOrCreate(
                ['user_id' => $xabab->id, 'game_id' => $game->id],
                [
                    'title' => $entry['title'],
                    'content' => $entry['content'],
                    'contains_spoilers' => $entry['contains_spoilers'],
                ],
            );
        }

        $gta6 = Game::where('slug', 'grand-theft-auto-vi')->first();
        if ($gta6) {
            Hype::updateOrCreate(
                ['user_id' => $xabab->id, 'game_id' => $gta6->id],
                [
                    'hype_level' => 5,
                    'is_post_release' => false,
                ],
            );
        }
    }
}
