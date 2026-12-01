<?php

declare(strict_types=1);

use App\Http\Controllers\ExploreController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PlaysController;
use App\Http\Controllers\QuizPageController;
use App\Http\Controllers\RunController;
use App\Http\Controllers\VoteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ExploreController::class, 'index'])->name('home');

Route::get('q/{quiz}', [QuizPageController::class, 'show'])->name('quiz.show');

Route::post('q/{quiz}/vote', VoteController::class)
    ->middleware(['auth', 'throttle:vote'])
    ->name('quiz.vote');

Route::post('q/{quiz}/runs', [RunController::class, 'store'])
    ->middleware('throttle:start-run')
    ->name('runs.store');

Route::post('runs/{run}/submit', [RunController::class, 'submit'])->name('runs.submit');

// R7.6 — My plays. Guests have no history to show, so this one needs auth.
Route::get('plays', [PlaysController::class, 'index'])
    ->middleware('auth')
    ->name('plays');

require __DIR__.'/auth.php';
require __DIR__.'/studio.php';

Route::post('locale', LocaleController::class)->name('locale.store');

Route::get('privacy', [LegalController::class, 'privacy'])->name('privacy');
Route::get('terms', [LegalController::class, 'terms'])->name('terms');
