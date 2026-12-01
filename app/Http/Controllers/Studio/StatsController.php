<?php

declare(strict_types=1);

namespace App\Http\Controllers\Studio;

use App\Models\Quiz;
use App\Queries\QuizAnalytics;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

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
                'is_self_reported' => true,
            ],
            'analytics' => $analytics->for($quiz),
        ]);
    }
}
