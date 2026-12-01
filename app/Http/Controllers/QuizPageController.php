<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\QuizUserStat;
use App\Queries\SuggestedQuizzes;
use App\Support\Scoring;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class QuizPageController
{
    public function show(Request $request, Quiz $quiz, SuggestedQuizzes $suggestedQuizzes): Response
    {
        $user = $request->user();
        $isCreator = $quiz->isOwnedBy($user);

        if (! $quiz->status->isPubliclyPlayable() && ! $isCreator) {
            abort_unless($quiz->status->value === 'unpublished', 403);

            return Inertia::render('Quiz', [
                'unavailable' => true,
                'quiz' => ['title' => $quiz->title],
            ]);
        }

        $quiz->loadCount('questions');
        $quiz->load('creator');

        return Inertia::render('Quiz', [
            'unavailable' => false,
            'quiz' => [
                'ulid' => $quiz->ulid,
                'title' => $quiz->title,
                'description' => $quiz->description,
                'creator' => [
                    'name' => $quiz->creator->name,
                    'avatar_url' => $quiz->creator->avatar_url,
                ],
                'seconds_per_question' => $quiz->seconds_per_question,
                'question_count' => $quiz->questions_count,
                'is_playable' => $quiz->questions_count > 0,
                'upvotes_count' => $quiz->upvotes_count,
                'runs_count' => $quiz->runs_count,
                'status' => $quiz->status->value,
                'is_creator' => $isCreator,
            ],

            'stats' => [
                'has_enough_runs' => $quiz->hasEnoughRuns(),
                'minimum_runs' => Quiz::MINIMUM_COUNTED_RUNS,
                'average_score' => $quiz->averageScore(),
                'average_score_fraction' => $quiz->averageScoreFraction(),
                'max_score' => Scoring::maxScore($quiz->questions()->count()),
                'runs_count' => $quiz->runs_count,
            ],

            'your_stats' => $this->yourStats($user?->id, $quiz->id),

            // R8.1 — signed in, published and listed, not your own.
            'can_vote' => $user !== null && $user->can('vote', $quiz),
            'has_voted' => $user !== null && $quiz->votes()->where('user_id', $user->id)->exists(),

            'suggestions' => $suggestedQuizzes->for($quiz, $user),
        ]);
    }

    /** @return array<string, mixed>|null */
    private function yourStats(?int $userId, int $quizId): ?array
    {
        if ($userId === null) {
            return null;
        }

        $stat = QuizUserStat::query()
            ->where('user_id', $userId)
            ->where('quiz_id', $quizId)
            ->first();

        if ($stat === null) {
            return null;
        }

        return [
            'attempts' => $stat->attempts,
            'best_score' => $stat->best_score,
        ];
    }
}
