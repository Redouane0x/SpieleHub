<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $ratings = $user->ratings()
            ->with('game')
            ->latest()
            ->get();

        $reviews = $user->reviews()
            ->with('game')
            ->latest()
            ->get();

        $hypes = $user->hypes()
            ->with('game')
            ->latest()
            ->get();

        $averageUserRating = $ratings->isNotEmpty()
            ? round((float) $ratings->avg('score'), 1)
            : null;

        return view('dashboard', compact(
            'ratings',
            'reviews',
            'hypes',
            'averageUserRating',
        ));
    }
}
