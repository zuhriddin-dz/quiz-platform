<?php

declare(strict_types=1);

namespace App\Http\Controllers\Studio;

use App\Models\Quiz;
use App\Queries\QuizAnalytics;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * GET /studio/quizzes/{quiz}/stats — R9.1 to R9.5.
 *
 * R9.5 — `QuizPolicy::viewStats` follows ownership alone and ignores status,
 * so an unpublished quiz's analytics stay fully available. That is the whole
 * point of unpublishing rather than deleting.
 */
final class StatsController
{
    public function show(Request $request, Quiz $quiz, QuizAnalytics $analytics): Response
    {
        abort_unless($request->user()->can('viewStats', $quiz), 403);

        return Inertia::render('studio/Stats', [
            'quiz' => [
                'ulid' => $quiz->ulid,
                'title' => $quiz->title,
                'status' => $quiz->status->value,
                'status_label' => $quiz->status->label(),
                'seconds_per_question' => $quiz->seconds_per_question,
                // R9.4 — drives the "self-reported" labelling.
                // R9.4 + R13.1 — always true now. The one remaining engine
                // times answers in the browser, so every result on this page
                // is self-reported.
                'is_self_reported' => true,
            ],
            'analytics' => $analytics->for($quiz),
        ]);
    }
}
