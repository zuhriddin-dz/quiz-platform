<?php

declare(strict_types=1);

namespace App\Actions\Quiz;

use App\Enums\QuizStatus;
use App\Models\Quiz;
use Illuminate\Support\Facades\DB;

final class PublishQuiz
{
    public function handle(Quiz $quiz, bool $isListed): Quiz
    {
        return DB::transaction(function () use ($quiz, $isListed): Quiz {
            $quiz->status = QuizStatus::Published;

            // R4.3 — chosen again on every publish, so it is always written.
            $quiz->is_listed = $isListed;

            $quiz->published_at ??= now();

            $quiz->save();

            return $quiz;
        });
    }
}
