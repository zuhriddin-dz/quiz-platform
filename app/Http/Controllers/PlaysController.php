<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\QuizUserStat;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PlaysController
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $plays = QuizUserStat::query()
            ->where('user_id', $user->id)
            ->with(['quiz.creator'])
            ->orderByDesc('last_played_at')
            ->get()
            ->map(function (QuizUserStat $stat) use ($user): array {
                $quiz = $stat->quiz;

                $isPlayable = $quiz->status->isPubliclyPlayable() || $quiz->isOwnedBy($user);

                return [
                    'ulid' => $quiz->ulid,
                    'title' => $quiz->title,
                    'creator' => [
                        'name' => $quiz->creator->name,
                        'avatar_url' => $quiz->creator->avatar_url,
                    ],
                    'question_count' => $quiz->questions()->count(),

                    // R7.6 + R12.4 — status, attempts, best score.
                    'attempts' => $stat->attempts,
                    'best_score' => $stat->best_score,
                    'max_score' => $stat->max_score,
                    'last_played_at' => $stat->last_played_at->toDateString(),

                    'is_playable' => $isPlayable,
                ];
            });

        return Inertia::render('Plays', [
            'plays' => $plays->all(),
        ]);
    }
}
