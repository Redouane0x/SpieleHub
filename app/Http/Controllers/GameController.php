<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Services\IgdbGameService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GameController extends Controller
{
    public function __construct(private readonly IgdbGameService $igdbGameService) {}

    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $genre = trim($request->string('genre')->toString());
        $status = $request->string('status')->toString();
        $sort = $request->string('sort')->toString();
        if (!in_array($sort, ['recent', 'rating', 'hype'], true)) {
            $sort = 'recent';
        }

        $apiUnavailable = false;
        $games = null;

        if ($search !== '' || $status === 'upcoming') {
            $games = $this->igdbGameService->searchGames(
                search: $search,
                page: max(1, $request->integer('page', 1)),
                perPage: 12,
                genre: $genre !== '' ? $genre : null,
                status: in_array($status, ['released', 'upcoming'], true) ? $status : null,
                path: $request->url(),
                query: $request->query(),
                sort: $sort,
            );

            if ($games === null) {
                $apiUnavailable = true;
            }
        }

        if ($games === null) {
            $query = Game::query()
                ->withAvg('ratings', 'score')
                ->withCount('reviews')
                ->withSum('hypes', 'hype_level');

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('developer', 'like', "%{$search}%")
                        ->orWhere('genre', 'like', "%{$search}%");
                });
            }

            if ($genre !== '') {
                $query->where('genre', $genre);
            }

            if ($status === 'released') {
                $query->where('is_released', true);
            } elseif ($status === 'upcoming') {
                $query->where('is_released', false);
            }

            if ($sort === 'rating') {
                $query->orderByDesc('ratings_avg_score')->orderByDesc('release_date');
            } elseif ($sort === 'hype') {
                $query->orderByDesc('hypes_sum_hype_level')->orderByDesc('release_date');
            } else {
                $query->orderByRaw('CASE WHEN cover_url IS NOT NULL AND cover_url != "" THEN 0 ELSE 1 END')
                    ->orderByDesc('release_date');
            }

            $games = $query
                ->paginate(12)
                ->withQueryString();
        }

        // Liste des genres uniques pour le filtre
        $genres = Game::query()
            ->whereNotNull('genre')
            ->where('genre', '!=', '')
            ->distinct()
            ->orderBy('genre')
            ->pluck('genre');

        return view('games.index', compact('games', 'genres', 'apiUnavailable'));
    }

    public function show(string $slug): View
    {
        $game = Game::query()
            ->where('slug', $slug)
            ->with([
                'reviews.user',
                'ratings',
                'hypes',
            ])
            ->first();

        if ($game === null) {
            $game = $this->igdbGameService->findBySlug($slug);

            if ($game === null) {
                abort(404);
            }
        }

        // Calcul de la note moyenne
        $averageRating = $game->ratings->isNotEmpty()
            ? round((float) $game->ratings->avg('score'), 1)
            : null;

        // Récupération de la note de l'utilisateur connecté (si authentifié)
        $userRating = auth()->check()
            ? $game->ratings->firstWhere('user_id', auth()->id())
            : null;

        $hypeScore = (int) $game->hypes->sum('hype_level');
        $hypeCount = $game->hypes->count();
        $preReleaseHypes = $game->hypes->where('is_post_release', false);
        $postReleaseHypes = $game->hypes->where('is_post_release', true);
        $preHypeScore = (int) $preReleaseHypes->sum('hype_level');
        $preHypeCount = $preReleaseHypes->count();
        $postHypeScore = (int) $postReleaseHypes->sum('hype_level');
        $postHypeCount = $postReleaseHypes->count();
        $userHype = auth()->check()
            ? $game->hypes
                ->where('user_id', auth()->id())
                ->firstWhere('is_post_release', (bool) $game->is_released)
            : null;

        return view('games.show', compact(
            'game',
            'averageRating',
            'userRating',
            'hypeScore',
            'hypeCount',
            'preHypeScore',
            'preHypeCount',
            'postHypeScore',
            'postHypeCount',
            'userHype'
        ));
    }
}
