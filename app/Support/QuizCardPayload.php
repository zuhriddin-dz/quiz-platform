<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Quiz;

/** The one shape a quiz card has, wherever it is listed. */
final class QuizCardPayload
{
    /** @return array<string, mixed> */
    public static function from(Quiz $quiz): array
    {
        return [
            'ulid' => $quiz->ulid,
            'title' => $quiz->title,
            'creator' => [
                'name' => $quiz->creator->name,
                'avatar_url' => $quiz->creator->avatar_url,
            ],
            'question_count' => self::questionCount($quiz),
            'seconds_per_question' => $quiz->seconds_per_question,
            'upvotes_count' => $quiz->upvotes_count,
            'runs_count' => $quiz->runs_count,
        ];
    }

    private static function questionCount(Quiz $quiz): int
    {
        if ($quiz->questions_count !== null) {
            return (int) $quiz->questions_count;
        }

        return $quiz->relationLoaded('questions')
            ? $quiz->questions->count()
            : $quiz->questions()->count();
    }
}
