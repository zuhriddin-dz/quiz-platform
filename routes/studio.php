<?php

declare(strict_types=1);

use App\Http\Controllers\Studio\QuizController;
use App\Http\Controllers\Studio\QuizGeneratorController;
use App\Http\Controllers\Studio\QuizLifecycleController;
use App\Http\Controllers\Studio\StatsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Creator Studio
|--------------------------------------------------------------------------
|
| R3.5 — the whole group is signed-in only. Per-quiz authorization is the
| QuizPolicy's job, not a middleware's: "the creator, and only while it is a
| draft" is not something a route can express.
|
| Phase 3 added the authoring routes, Phase 4 the lifecycle ones and Phase 9
| the stats page. Phase 11 added the two generate routes, which go BEYOND the
| spec's route table (§10): the PRD does not describe AI generation at all.
|
| Note there are no question endpoints, by design: the spec's table has none.
| The editor is one form, and PUT /studio/quizzes/{quiz} syncs its questions.
|
*/

Route::middleware('auth')->prefix('studio')->name('studio.')->group(function (): void {
    Route::get('/', [QuizController::class, 'index'])->name('index');

    Route::get('quizzes/create', [QuizController::class, 'create'])->name('quizzes.create');
    Route::post('quizzes', [QuizController::class, 'store'])->name('quizzes.store');

    /*
     * R11 — AI generation. Both routes 404 when no API key is configured, so
     * the feature is absent rather than broken on a server without one.
     *
     * `generate` sits above every `quizzes/{quiz}` route for the same reason
     * `create` does: it is a literal segment, and a route parameter declared
     * first would swallow it.
     *
     * The POST is throttled on top of the group's auth. It is the only
     * endpoint in the app that spends money per request, so an unthrottled
     * loop here is not a write amplifier like `start-run` is — it is a bill.
     */
    Route::get('quizzes/generate', [QuizGeneratorController::class, 'create'])
        ->name('quizzes.generate');
    Route::post('quizzes/generate', [QuizGeneratorController::class, 'store'])
        ->middleware('throttle:generate-quiz')
        ->name('quizzes.generate.store');

    Route::get('quizzes/{quiz}/edit', [QuizController::class, 'edit'])->name('quizzes.edit');
    Route::put('quizzes/{quiz}', [QuizController::class, 'update'])->name('quizzes.update');

    // Phase 4 — lifecycle. POST, never GET: each one changes state.
    Route::post('quizzes/{quiz}/publish', [QuizLifecycleController::class, 'publish'])
        ->name('quizzes.publish');
    Route::post('quizzes/{quiz}/unpublish', [QuizLifecycleController::class, 'unpublish'])
        ->name('quizzes.unpublish');
    Route::post('quizzes/{quiz}/duplicate', [QuizLifecycleController::class, 'duplicate'])
        ->name('quizzes.duplicate');
    Route::delete('quizzes/{quiz}', [QuizLifecycleController::class, 'destroy'])
        ->name('quizzes.destroy');

    // Phase 9 — analytics. Available whatever the status (R9.5).
    Route::get('quizzes/{quiz}/stats', [StatsController::class, 'show'])
        ->name('quizzes.stats');
});
