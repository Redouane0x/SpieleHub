<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\HypeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserProfileController;
use Illuminate\Support\Facades\Route;

// Catalogue public & fiche détail d'un jeu
Route::get('/', [GameController::class, 'index'])->name('home');
Route::get('/games', [GameController::class, 'index'])->name('games.index');
Route::get('/games/{slug}', [GameController::class, 'show'])->name('games.show');
Route::get('/users', [UserController::class, 'index'])->name('users.index');
Route::get('/user/{user:name}', UserProfileController::class)->name('users.show');

// Espace connecté (Breeze + notation & avis)
Route::get('/dashboard', DashboardController::class)
    ->middleware('auth')
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Notation, hype et publication d'avis sur un jeu
    Route::post('/games/{slug}/ratings', [RatingController::class, 'store'])->name('games.ratings.store');
    Route::post('/games/{slug}/hypes', [HypeController::class, 'store'])->name('games.hypes.store');
    Route::delete('/games/{slug}/hypes', [HypeController::class, 'destroy'])->name('games.hypes.destroy');
    Route::post('/games/{slug}/reviews', [ReviewController::class, 'store'])->name('games.reviews.store');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');
});

require __DIR__.'/auth.php';
