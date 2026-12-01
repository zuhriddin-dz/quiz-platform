<?php

declare(strict_types=1);

namespace App\Actions\Quiz;

use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Support\Facades\DB;

final class DuplicateQuiz
{
    public function handle(Quiz $quiz): Quiz
    {
        return DB::transaction(function () use ($quiz): Quiz {
            $copy = $quiz->creator->quizzes()->create([
                'title' => $quiz->title,
                'description' => $quiz->description,
                'seconds_per_question' => $quiz->seconds_per_question,
            ]);

            $quiz->questions()
                ->orderBy('position')
                ->get()
                ->each(function (Question $question, int $index) use ($copy): void {
                    $copy->questions()->create([
                        'position' => $index + 1,
                        'prompt' => $question->prompt,
                        'options' => $question->options,
                        'correct_option_index' => $question->correct_option_index,
                    ]);
                });

            return $copy;
        });
    }
}
