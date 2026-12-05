<?php

namespace App\Http\Controllers;

use App\Models\Rating;
use App\Services\IgdbGameService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    public function __construct(private readonly IgdbGameService $igdbGameService) {}

    public function store(Request $request, string $slug): RedirectResponse
    {
        $validated = $request->validate([
            'score' => ['required', 'integer', 'min:1', 'max:5'],
        ]);

        $game = $this->igdbGameService->findOrCreateBySlug($slug);
        if ($game === null) {
            abort(404);
        }

        Rating::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'game_id' => $game->id,
            ],
            [
                'score' => $validated['score'],
            ],
        );

        return back()->with('status', 'Votre note a bien été enregistrée.');
    }
}
