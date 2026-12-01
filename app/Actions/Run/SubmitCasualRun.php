<?php

declare(strict_types=1);

namespace App\Actions\Run;

use App\Enums\FailureReason;
use App\Models\Question;
use App\Models\QuizRun;
use App\Models\RunAnswer;
use App\Support\Scoring;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SubmitCasualRun
{
    public function __construct(private readonly FinishRun $finishRun) {}

    /**
     * @param  array<int, array<string, mixed>>  $answers
     * @return array<string, mixed>
     */
    public function handle(QuizRun $run, array $answers): array
    {
        $questions = Question::query()
            ->whereIn('id', $run->question_order)
            ->get()
            ->keyBy('id');

        $expectedCount = $run->questionCount();

        $correctCount = 0;
        $score = 0;
        $seen = [];
        $rows = [];

        foreach ($answers as $entry) {
            $questionId = (int) $entry['question_id'];

            // Not part of this run — a different quiz's question, or invented.
            if (! $questions->has($questionId)) {
                throw ValidationException::withMessages([
                    'answers' => 'The answer log refers to a question that is not in this run.',
                ]);
            }

            // The same question twice would let a player retry one question.
            if (isset($seen[$questionId])) {
                throw ValidationException::withMessages([
                    'answers' => 'The answer log contains the same question twice.',
                ]);
            }

            $seen[$questionId] = true;

            $question = $questions->get($questionId);
            $reason = isset($entry['reason']) ? FailureReason::from((string) $entry['reason']) : null;
            $chosenIndex = $entry['chosen_option_index'] ?? null;
            $chosenIndex = $chosenIndex === null ? null : (int) $chosenIndex;

            if ($reason !== null) {
                $rows[] = $this->row($run, $question, null, false, $reason, $entry, 0);

                continue;
            }

            $isCorrect = $chosenIndex !== null
                && $chosenIndex === $question->correct_option_index;

            $points = Scoring::points(
                $isCorrect,
                $this->reportedSeconds($entry),
                $run->quiz->seconds_per_question,
            );

            $rows[] = $this->row(
                $run,
                $question,
                $chosenIndex,
                $isCorrect,
                $isCorrect ? null : FailureReason::WrongAnswer,
                $entry,
                $points,
            );

            if ($isCorrect) {
                $correctCount++;
            }

            $score += $points;
        }

        if (count($rows) !== $expectedCount) {
            throw ValidationException::withMessages([
                'answers' => 'The answer log does not cover every question in this run.',
            ]);
        }

        return DB::transaction(function () use ($run, $rows, $score, $correctCount, $expectedCount): array {
            foreach ($rows as $row) {
                RunAnswer::create($row);
            }

            $maxScore = Scoring::maxScore($expectedCount);

            $stats = $this->finishRun->complete($run, $score, $maxScore, $correctCount);

            return [
                'verdict' => 'finished',
                'score' => $score,
                'max_score' => $maxScore,
                'correct_count' => $correctCount,
                'question_count' => $expectedCount,
                ...$stats,
            ];
        });
    }

    /** @param  array<string, mixed>  $entry */
    private function reportedSeconds(array $entry): float
    {
        return max(0, min((int) ($entry['time_ms'] ?? 0), 600_000)) / 1000;
    }

    /**
     * @param  array<string, mixed>  $entry
     * @return array<string, mixed>
     */
    private function row(
        QuizRun $run,
        Question $question,
        ?int $chosenIndex,
        bool $isCorrect,
        ?FailureReason $reason,
        array $entry,
        int $points,
    ): array {
        return [
            'quiz_run_id' => $run->id,
            'question_id' => $question->id,
            'chosen_option_index' => $chosenIndex,
            'is_correct' => $isCorrect,
            'failure_reason' => $reason,
            'time_ms' => max(0, min((int) ($entry['time_ms'] ?? 0), 600_000)),
            'points' => $points,
        ];
    }
}
