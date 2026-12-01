<?php

declare(strict_types=1);

namespace App\Actions\Run;

use App\Enums\RunStatus;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizRun;
use App\Models\User;
use App\Support\AnswerHash;
use App\Support\Scoring;
use Illuminate\Support\Facades\DB;

final class StartCasualRun
{
    public function handle(Quiz $quiz, ?User $user, ?string $guestToken): array
    {
        return DB::transaction(function () use ($quiz, $user, $guestToken): array {
            $this->abandonPreviousRuns($quiz, $user, $guestToken);

            $questions = $quiz->questions()->get();
            $salt = AnswerHash::generateSalt();

            $run = QuizRun::create([
                'quiz_id' => $quiz->id,
                'user_id' => $user?->id,
                'guest_token' => $user === null ? $guestToken : null,
                'question_order' => $questions->pluck('id')->all(),
                'salt' => $salt,
                'status' => RunStatus::InProgress,
                'score' => 0,
                'max_score' => 0,
                'correct_count' => 0,
                'started_at' => now(),
            ]);

            return [
                'run' => [
                    'id' => $run->id,
                    'question_count' => $questions->count(),
                    'seconds_per_question' => $quiz->seconds_per_question,

                    'points_per_question' => Scoring::max(),
                    'base_fraction' => Scoring::base(),
                    'max_score' => Scoring::maxScore($questions->count()),

                    'salt' => $salt,
                ],
                'questions' => $questions->map(fn (Question $question): array => [
                    'id' => $question->id,
                    'prompt' => $question->prompt,
                    'options' => $question->options,
                    'answer_hash' => AnswerHash::for(
                        $salt,
                        $question->id,
                        (string) $question->correctOptionText(),
                    ),
                ])->values()->all(),
            ];
        });
    }

    private function abandonPreviousRuns(Quiz $quiz, ?User $user, ?string $guestToken): void
    {
        QuizRun::query()
            ->where('quiz_id', $quiz->id)
            ->where('status', RunStatus::InProgress->value)
            ->when(
                $user !== null,
                fn ($query) => $query->where('user_id', $user->id),
                fn ($query) => $query->where('guest_token', $guestToken),
            )
            ->update([
                'status' => RunStatus::Abandoned->value,
                'finished_at' => now(),
            ]);
    }
}
