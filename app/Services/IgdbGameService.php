<?php

namespace App\Services;

use App\Models\Game;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class IgdbGameService
{
    public function searchGames(
        string $search,
        int $page = 1,
        int $perPage = 12,
        ?string $genre = null,
        ?string $status = null,
        string $path = '/games',
        array $query = [],
    ): ?LengthAwarePaginator {
        $clientId = config('services.igdb.client_id');
        $clientSecret = config('services.igdb.client_secret');

        if (!$clientId || !$clientSecret) {
            return null;
        }

        $token = Cache::get('igdb_access_token');

        if (!$token) {
            try {
                $tokenResponse = Http::asForm()->timeout(10)->post(
                    config('services.igdb.token_url', 'https://id.twitch.tv/oauth2/token'),
                    [
                        'client_id' => $clientId,
                        'client_secret' => $clientSecret,
                        'grant_type' => 'client_credentials',
                    ],
                );
            } catch (\Throwable) {
                return null;
            }

            $token = $tokenResponse->json('access_token');
            if (!$token) {
                return null;
            }

            $expiresIn = (int) $tokenResponse->json('expires_in', 3600);
            Cache::put('igdb_access_token', $token, now()->addSeconds(max(60, $expiresIn - 300)));
        }

        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;
        $search = trim($search);

        $where = ['version_parent = null', 'game_type = (0,8,9,10)'];
        $todayEnd = Carbon::today()->endOfDay()->timestamp;

        if ($status === 'upcoming') {
            $where[] = "(first_release_date > {$todayEnd} | first_release_date = null)";
        } elseif ($status === 'released') {
            $where[] = "(first_release_date != null & first_release_date <= {$todayEnd})";
        }

        if ($genre) {
            $genre = trim($genre);
            $where[] = "genres.name ~ *\"{$genre}\"*";
        }

        $body = "fields id,name,slug,summary,first_release_date,cover.image_id,genres.name,platforms.name,platforms.abbreviation,involved_companies.developer,involved_companies.company.name,game_type;\n"
            ."search \"{$search}\";\n"
            .'where '.implode(' & ', $where).";\n"
            ."limit {$perPage};\n"
            ."offset {$offset};";

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'Client-ID' => $clientId,
                    'Authorization' => "Bearer {$token}",
                    'Accept' => 'application/json',
                ])
                ->withBody($body, 'text/plain')
                ->post(rtrim((string) config('services.igdb.base_url', 'https://api.igdb.com/v4'), '/').'/games');
        } catch (\Throwable) {
            return null;
        }

        if ($response->failed() || !is_array($response->json())) {
            return null;
        }

        $games = collect($response->json())->map(fn (array $item): Game => $this->toGame($item))->values();
        $total = $response->header('X-Count');

        return new LengthAwarePaginator(
            $games,
            is_numeric($total) ? (int) $total : $games->count(),
            $perPage,
            $page,
            ['path' => $path, 'query' => $query],
        );
    }

    private function toGame(array $item): Game
    {
        $title = $item['name'] ?? 'Jeu sans titre';
        $releaseDate = ! empty($item['first_release_date'])
            ? Carbon::createFromTimestampUTC((int) $item['first_release_date'])
            : null;

        $platforms = collect($item['platforms'] ?? [])
            ->map(fn (array $p): ?string => $p['abbreviation'] ?? $p['name'] ?? null)
            ->filter()
            ->unique()
            ->take(4)
            ->implode(' / ');

        $developer = collect($item['involved_companies'] ?? [])
            ->firstWhere('developer', true)['company']['name'] ?? null;

        $coverUrl = ! empty($item['cover']['image_id'])
            ? "https://images.igdb.com/igdb/image/upload/t_cover_big/{$item['cover']['image_id']}.jpg"
            : null;

        $game = new Game([
            'title' => $title,
            'slug' => $item['slug'] ?? Str::slug($title),
            'description' => $item['summary'] ?? '',
            'cover_url' => $coverUrl,
            'developer' => $developer,
            'platform' => $platforms ?: 'Multiplateforme',
            'genre' => $item['genres'][0]['name'] ?? 'Jeu vidéo',
            'release_date' => $releaseDate?->toDateString(),
            'is_released' => $releaseDate !== null && $releaseDate->copy()->startOfDay()->lte(Carbon::today()),
        ]);

        $game->setAttribute('ratings_avg_score', null);
        $game->setAttribute('reviews_count', 0);

        return $game;
    }
}
