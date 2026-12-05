<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Hype;
use App\Services\IgdbGameService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HypeController extends Controller
{
    public function __construct(private readonly IgdbGameService $igdbGameService) {}

    public function store(Request $request, string $slug): RedirectResponse
    {
        $validated = $request->validate([
            'hype_level' => ['required', 'integer', 'min:1', 'max:3'],
        ]);

        $game = $this->igdbGameService->findOrCreateBySlug($slug);
        if ($game === null) {
            abort(404);
        }

        Hype::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'game_id' => $game->id,
                'is_post_release' => (bool) $game->is_released,
            ],
            [
                'hype_level' => $validated['hype_level'],
            ],
        );

        return back()->with('status', 'Votre niveau de hype a bien été enregistré.');
    }

    public function destroy(Request $request, string $slug): RedirectResponse
    {
        $game = Game::query()->where('slug', $slug)->first();

        if ($game !== null) {
            Hype::query()
                ->where('user_id', $request->user()->id)
                ->where('game_id', $game->id)
                ->where('is_post_release', (bool) $game->is_released)
                ->delete();
        }

        return back()->with('status', 'Votre hype a bien été retirée.');
    }
}
