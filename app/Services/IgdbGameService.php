<?php

namespace App\Services;

use App\Models\Game;
use Carbon\Carbon;
use Illuminate\Http\Client\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class IgdbGameService
{
    private const FIELDS = 'id,name,slug,summary,first_release_date,cover.image_id,genres.name,platforms.name,platforms.abbreviation,involved_companies.developer,involved_companies.publisher,involved_companies.company.name,game_type';

    public function searchGames(
        ?string $search = null,
        int $page = 1,
        int $perPage = 12,
        ?string $genre = null,
        ?string $status = null,
        string $path = '/games',
        array $query = [],
        string $sort = 'recent',
    ): ?LengthAwarePaginator {
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;
        $search = trim((string) $search);

        $where = ['version_parent = null', 'game_type = (0,8,9,10)'];
        $todayEnd = Carbon::today()->endOfDay()->timestamp;

        if ($status === 'upcoming') {
            $where[] = $search !== ''
                ? "(first_release_date > {$todayEnd} | first_release_date = null)"
                : "first_release_date > {$todayEnd}";
        } elseif ($status === 'released') {
            $where[] = "(first_release_date != null & first_release_date <= {$todayEnd})";
        }

        if ($genre) {
            $genre = trim($genre);
            $where[] = "genres.name ~ *\"{$genre}\"*";
        }

        $lines = ['fields '.self::FIELDS.';'];

        if ($search !== '') {
            $lines[] = "search \"{$search}\";";
        }

        $lines[] = 'where '.implode(' & ', $where).';';

        if ($search === '') {
            if ($sort === 'hype') {
                $lines[] = 'sort hypes desc;';
            } elseif ($sort === 'rating') {
                $lines[] = 'sort total_rating desc;';
            } else {
                $lines[] = $status === 'upcoming'
                    ? 'sort first_release_date asc;'
                    : 'sort first_release_date desc;';
            }
        }

        $lines[] = "limit {$perPage};";
        $lines[] = "offset {$offset};";

        $body = implode("\n", $lines);

        $response = $this->postGames($body);
        if ($response === null) {
            return null;
        }

        $items = collect($response->json())
            ->filter(fn ($item) => is_array($item))
            ->map(fn (array $item) => $this->mapAttributes($item))
            ->values();

        $slugs = $items->pluck('slug')->all();
        $localGames = $slugs !== []
            ? Game::query()
                ->whereIn('slug', $slugs)
                ->withAvg('ratings', 'score')
                ->withCount('reviews')
                ->withSum('hypes', 'hype_level')
                ->get()
                ->keyBy('slug')
            : collect();

        $games = collect();
        foreach ($items as $attributes) {
            $localGame = $localGames->get($attributes['slug']);

            if ($localGame) {
                if (!$localGame->cover_url && $attributes['cover_url']) {
                    $localGame->cover_url = $attributes['cover_url'];
                }

                $games->push($localGame);

                continue;
            }

            $game = new Game($attributes);
            $game->setAttribute('ratings_avg_score', null);
            $game->setAttribute('reviews_count', 0);
            $game->setAttribute('hypes_sum_hype_level', 0);
            $games->push($game);
        }

        $total = $response->header('X-Count');

        return new LengthAwarePaginator(
            $games,
            is_numeric($total) ? (int) $total : $games->count(),
            $perPage,
            $page,
            ['path' => $path, 'query' => $query],
        );
    }

    public function findBySlug(string $slug): ?Game
    {
        $slug = trim($slug);
        $body = 'fields '.self::FIELDS.";\n"
            ."where slug = \"{$slug}\";\n"
            .'limit 1;';

        $response = $this->postGames($body);
        if ($response === null) {
            return null;
        }

        $item = $response->json()[0] ?? null;
        if (!is_array($item)) {
            return null;
        }

        $game = new Game($this->mapAttributes($item));
        $game->setRelation('reviews', collect());
        $game->setRelation('ratings', collect());
        $game->setRelation('hypes', collect());

        return $game;
    }

    public function findOrCreateBySlug(string $slug): ?Game
    {
        $existing = Game::query()->where('slug', $slug)->first();
        if ($existing !== null) {
            return $existing;
        }

        $slug = trim($slug);
        $body = 'fields '.self::FIELDS.";\n"
            ."where slug = \"{$slug}\";\n"
            .'limit 1;';

        $response = $this->postGames($body);
        if ($response === null) {
            return null;
        }

        $item = $response->json()[0] ?? null;
        if (!is_array($item)) {
            return null;
        }

        $attributes = $this->mapAttributes($item);

        return Game::firstOrCreate(
            ['slug' => $attributes['slug']],
            $attributes,
        );
    }

    public function fetchTopRatedGames(int $limit = 30): array
    {
        $games = [];

        while (count($games) < $limit) {
            $chunkSize = min(500, $limit - count($games));
            $offset = count($games);

            $body = 'fields '.self::FIELDS.";\n"
                ."where version_parent = null & game_type = (0,8,9,10) & total_rating != null & total_rating_count >= 50;\n"
                ."sort total_rating desc;\n"
                ."limit {$chunkSize};\n"
                ."offset {$offset};";

            $response = $this->postGames($body);
            if ($response === null) {
                break;
            }

            $items = $response->json();
            if (!is_array($items) || $items === []) {
                break;
            }

            foreach ($items as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $games[] = $this->mapAttributes($item);
            }

            if (count($items) < $chunkSize) {
                break;
            }
        }

        return $games;
    }

    public function getGenres(): array
    {
        $response = $this->postGames("fields name;\nsort name asc;\nlimit 50;", '/genres');
        if ($response === null) {
            return [];
        }

        $genres = [];
        foreach ($response->json() as $item) {
            if (is_array($item) && !empty($item['name'])) {
                $genres[] = $item['name'];
            }
        }

        return $genres;
    }

    private function postGames(string $body, string $endpoint = '/games'): ?Response
    {
        $clientId = config('services.igdb.client_id');
        if (!$clientId) {
            return null;
        }

        $token = $this->getAccessToken();
        if (!$token) {
            return null;
        }

        $url = rtrim((string) config('services.igdb.base_url', 'https://api.igdb.com/v4'), '/').$endpoint;

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'Client-ID' => $clientId,
                    'Authorization' => "Bearer {$token}",
                    'Accept' => 'application/json',
                ])
                ->withBody($body, 'text/plain')
                ->post($url);

            if ($response->status() === 401) {
                Cache::forget('igdb_access_token');
                $token = $this->getAccessToken();
                if (!$token) {
                    return null;
                }

                $response = Http::timeout(10)
                    ->withHeaders([
                        'Client-ID' => $clientId,
                        'Authorization' => "Bearer {$token}",
                        'Accept' => 'application/json',
                    ])
                    ->withBody($body, 'text/plain')
                    ->post($url);
            }
        } catch (\Throwable) {
            return null;
        }

        if ($response->failed() || !is_array($response->json())) {
            return null;
        }

        return $response;
    }

    private function getAccessToken(): ?string
    {
        $token = Cache::get('igdb_access_token');
        if ($token) {
            return $token;
        }

        $clientId = config('services.igdb.client_id');
        $clientSecret = config('services.igdb.client_secret');
        if (!$clientId || !$clientSecret) {
            return null;
        }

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

        return $token;
    }

    private function mapAttributes(array $item): array
    {
        $title = $item['name'] ?? 'Jeu sans titre';
        $releaseDate = !empty($item['first_release_date'])
            ? Carbon::createFromTimestampUTC((int) $item['first_release_date'])
            : null;

        $platforms = collect($item['platforms'] ?? [])
            ->map(fn (array $p) => $p['abbreviation'] ?? $p['name'] ?? null)
            ->filter()
            ->unique()
            ->take(4)
            ->implode(' / ');

        $companies = collect($item['involved_companies'] ?? []);
        $developer = $companies->firstWhere('developer', true)['company']['name'] ?? null;
        $publisher = $companies->firstWhere('publisher', true)['company']['name'] ?? null;

        $coverUrl = !empty($item['cover']['image_id'])
            ? "https://images.igdb.com/igdb/image/upload/t_cover_big/{$item['cover']['image_id']}.jpg"
            : null;

        return [
            'title' => $title,
            'slug' => $item['slug'] ?? Str::slug($title),
            'description' => $item['summary'] ?? '',
            'cover_url' => $coverUrl,
            'developer' => $developer,
            'publisher' => $publisher,
            'platform' => $platforms ?: 'Multiplateforme',
            'genre' => $item['genres'][0]['name'] ?? 'Jeu vidéo',
            'release_date' => $releaseDate?->toDateString(),
            'is_released' => $releaseDate !== null && $releaseDate->copy()->startOfDay()->lte(Carbon::today()),
        ];
    }
}
