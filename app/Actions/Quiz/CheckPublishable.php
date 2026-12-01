<?php

declare(strict_types=1);

namespace App\Actions\Quiz;

use App\Models\Question;
use App\Models\Quiz;

final class CheckPublishable
{
    public const MIN_QUESTIONS = 5;

    public const MAX_QUESTIONS = 15;

    public const MIN_SECONDS = 2;

    public const MAX_SECONDS = 10;

    /** @return array<int, string> empty when the quiz may be published */
    public function blockers(Quiz $quiz): array
    {
        $blockers = [];

        $questions = $quiz->relationLoaded('questions')
            ? $quiz->questions
            : $quiz->questions()->get();

        $count = $questions->count();

        if ($count < self::MIN_QUESTIONS) {
            $blockers[] = __('app.publish.too_few', [
                'min' => self::MIN_QUESTIONS,
                'total' => $count,
            ]);
        }

        if ($count > self::MAX_QUESTIONS) {
            $blockers[] = __('app.publish.too_many', [
                'max' => self::MAX_QUESTIONS,
                'total' => $count,
            ]);
        }

        // Report positions, not ids: that is what the creator sees in the editor.
        $incomplete = $questions
            ->reject(fn (Question $question): bool => $question->isComplete())
            ->map(fn (Question $question): int => $question->position)
            ->values();

        if ($incomplete->isNotEmpty()) {
            $blockers[] = trans_choice('app.publish.incomplete', $incomplete->count(), [
                'positions' => $incomplete->join(', ', ' & '),
            ]);
        }

        if ($quiz->seconds_per_question < self::MIN_SECONDS
            || $quiz->seconds_per_question > self::MAX_SECONDS) {
            $blockers[] = __('app.publish.timer', [
                'min' => self::MIN_SECONDS,
                'max' => self::MAX_SECONDS,
            ]);
        }

        return $blockers;
    }

    public function passes(Quiz $quiz): bool
    {
        return $this->blockers($quiz) === [];
    }
}
