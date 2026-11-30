<?php

declare(strict_types=1);

namespace App\Actions\Run;

use App\Enums\FailureReason;
use App\Models\Question;
use App\Models\QuizRun;
use App\Models\RunAnswer;
use App\Support\QuestionPayload;
use App\Support\Scoring;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * R5.2, R5.3, R5.4 + R12.1, R12.2 — one strict-mode answer.
 *
 * The order of decisions below is the whole of the timing rule, so it is
 * worth stating plainly:
 *
 *   1. The server's clock is checked FIRST. If the answer arrived after
 *      `seconds_per_question + grace`, it is a timeout "whatever was clicked"
 *      (R5.3) — a correct answer that arrives too late earns nothing.
 *   2. Only then is a client-reported reason honoured.
 *   3. Only then is the actual choice compared.
 *
 * Doing it in any other order would let a slow client claim a late correct
 * answer, which is the exact thing strict mode exists to prevent. Removing
 * sudden death does not relax this — it tightens it, because the clock now
 * sets the POINTS rather than just the verdict, so every millisecond is worth
 * something to cheat for.
 *
 * What Phase 12 changed: a wrong answer, a timeout or a hidden tab scores zero
 * for that question and the run moves on. Nothing here ends a run early.
 */
final class AnswerQuestion
{
    public function __construct(private readonly FinishRun $finishRun) {}

    /**
     * @param  float  $receivedAt  unix timestamp with fraction, taken from the
     *                             request's arrival rather than from now(), so
     *                             our own processing time is not charged to
     *                             the player
     * @return array<string, mixed> the verdict payload
     */
    public function handle(
        QuizRun $run,
        ?int $displayedIndex,
        ?FailureReason $reportedReason,
        float $receivedAt,
    ): array {
        if ($run->status->isFinished()) {
            throw new RuntimeException('This run has already finished.');
        }

        $question = $this->currentQuestion($run);
        $quiz = $run->quiz;

        $elapsedMs = $this->elapsedMs($run, $receivedAt);
        $limitMs = (int) round(
            ($quiz->seconds_per_question + config('quiz.grace_seconds')) * 1000
        );

        // ---------------------------------------------------------- decide
        $chosenOriginalIndex = null;
        $isCorrect = false;
        $failureReason = null;

        if ($elapsedMs > $limitMs) {
            // 1. Too late, whatever was clicked.
            $failureReason = FailureReason::Timeout;
        } elseif ($reportedReason !== null) {
            // 2. The client says the timer ran out or the tab was hidden.
            $failureReason = $reportedReason;
        } else {
            // 3. A real choice. Map display position -> stored option.
            $chosenOriginalIndex = QuestionPayload::toOriginalIndex(
                $run,
                $question,
                (int) $displayedIndex,
            );

            $isCorrect = $chosenOriginalIndex !== null
                && $chosenOriginalIndex === $question->correct_option_index;

            if (! $isCorrect) {
                $failureReason = FailureReason::WrongAnswer;
            }
        }

        /*
         * Scored against the quiz's own limit, NOT the limit plus grace. The
         * grace exists to forgive network latency, not to hand out points for
         * it — an answer that used the grace window scores the floor, which is
         * what `Scoring::remaining()` clamps to.
         */
        $points = Scoring::points($isCorrect, $elapsedMs / 1000, $quiz->seconds_per_question);

        return DB::transaction(function () use (
            $run,
            $question,
            $chosenOriginalIndex,
            $isCorrect,
            $failureReason,
            $elapsedMs,
            $displayedIndex,
            $points,
        ): array {
            RunAnswer::create([
                'quiz_run_id' => $run->id,
                'question_id' => $question->id,
                // The ORIGINAL index, already mapped back, so analytics never
                // has to re-derive a per-run permutation.
                'chosen_option_index' => $chosenOriginalIndex,
                'is_correct' => $isCorrect,
                'failure_reason' => $failureReason,
                // Server-measured for strict mode.
                'time_ms' => $elapsedMs,
                'points' => $points,
            ]);

            /*
             * R12.3 — what the player is told between questions. The correct
             * answer is still never sent (R5.4): they learn THAT they were
             * wrong and what it cost, never which option they should have
             * picked, because the quiz is replayable and the shuffle is the
             * only thing protecting it.
             */
            $outcome = [
                'correct' => $isCorrect,
                'points' => $points,
                'failure_reason' => $failureReason?->value,
                // Echoed back so the player's own choice can be marked.
                'chosen_displayed_index' => $failureReason === FailureReason::WrongAnswer
                    ? $displayedIndex
                    : null,
            ];

            if ($run->isOnLastQuestion()) {
                $totals = $this->totals($run);

                $stats = $this->finishRun->complete(
                    $run,
                    $totals['score'],
                    $totals['max_score'],
                    $totals['correct_count'],
                );

                return [
                    'verdict' => 'finished',
                    ...$outcome,
                    ...$totals,
                    'question_count' => $run->questionCount(),
                    ...$stats,
                ];
            }

            // R5.4 — advance, reissue the clock, send the next question.
            $run->current_index++;
            $run->current_issued_at = now();
            $run->save();

            $running = $this->totals($run);

            return [
                'verdict' => 'next',
                ...$outcome,
                'score' => $running['score'],
                'max_score' => $running['max_score'],
                'question_count' => $run->questionCount(),
                'question' => QuestionPayload::forRun($run, $this->currentQuestion($run)),
            ];
        });
    }

    /**
     * Totals read back from `run_answers` rather than accumulated on the run
     * row.
     *
     * The stored answers are the record of what happened; a counter on the run
     * would be a second copy of the same fact, and the two can drift when an
     * answer is written and the counter is not. One extra aggregate per answer
     * is cheap — a run is at most fifteen rows.
     *
     * @return array{score: int, max_score: int, correct_count: int}
     */
    private function totals(QuizRun $run): array
    {
        $answers = RunAnswer::query()
            ->where('quiz_run_id', $run->id)
            ->selectRaw('COALESCE(SUM(points), 0) as points_sum')
            ->selectRaw('COALESCE(SUM(CASE WHEN is_correct THEN 1 ELSE 0 END), 0) as correct_sum')
            ->first();

        return [
            'score' => (int) $answers->points_sum,
            'max_score' => Scoring::maxScore($run->questionCount()),
            'correct_count' => (int) $answers->correct_sum,
        ];
    }

    /**
     * Elapsed since the question was issued. A run with no issue time (which
     * should not happen while in progress) is treated as instant rather than
     * as infinitely late, so a bug cannot cost a player their points.
     */
    private function elapsedMs(QuizRun $run, float $receivedAt): int
    {
        if ($run->current_issued_at === null) {
            return 0;
        }

        $elapsed = ($receivedAt - $run->current_issued_at->getTimestamp())
            - ($run->current_issued_at->micro / 1_000_000);

        return max(0, (int) round($elapsed * 1000));
    }

    private function currentQuestion(QuizRun $run): Question
    {
        $questionId = $run->currentQuestionId();

        if ($questionId === null) {
            throw new RuntimeException('This run has no current question.');
        }

        return Question::findOrFail($questionId);
    }
}
