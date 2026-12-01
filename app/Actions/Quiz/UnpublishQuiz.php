<?php

declare(strict_types=1);

namespace App\Actions\Quiz;

use App\Enums\QuizStatus;
use App\Models\Quiz;
use Illuminate\Support\Facades\DB;

final class UnpublishQuiz
{
    public function handle(Quiz $quiz): Quiz
    {
        return DB::transaction(function () use ($quiz): Quiz {
            $quiz->status = QuizStatus::Unpublished;

            $quiz->save();

            return $quiz;
        });
    }
}
