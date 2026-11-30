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

/**
 * R6.4 — the server re-checks the submitted log and derives pass or fail
 * itself.
 *
 * What it trusts and what it does not:
 *
 *   TRUSTED  `time_ms`, and a reported `timeout` / `focus_lost`. The client
 *            ran the clock, so there is nothing to compare against. This is
 *            why casual results are labelled "self-reported" (R6.5).
 *
 *   CHECKED  correctness, every time, against `correct_option_index`. A log
 *            claiming a wrong option was right simply fails.
 *
 *   REJECTED a log that is structurally impossible: a question that is not in
 *            this run, the same question twice, or a run that stops without
 *            saying why. Those are not "wrong answers" — they are a client
 *            that cannot be interpreted, so they get a 422 rather than a
 *            quietly recorded fail.
 *
 * R12.1 — every entry is read and scored. Processing used to stop at the first
 * incorrect one, because under sudden death there was nothing after it; now a
 * wrong answer is worth zero and the next question still counts.
 *
 * The protection that replaced "ignore everything after the failure" is the
 * completeness check at the end: a log must cover every question in the run.
 * A client that drops the ones it got wrong is rejected rather than rewarded.
 */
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

            /*
             * R12.1 — no `break`. Under sudden death this loop stopped at the
             * first failure, because there was nothing after it. Every entry
             * is now scored and the run continues, so a timeout on question
             * two and a correct answer on question three both count.
             */
            if ($reason !== null) {
                // A reported timeout or lost tab. Trusted as reported, worth
                // nothing (R12.2).
                $rows[] = $this->row($run, $question, null, false, $reason, $entry, 0);

                continue;
            }

            // R6.4 — correctness is RE-CHECKED here, never trusted. The hash
            // the client verified against proves only that it knew the right
            // answer's text, not that it picked it.
            $isCorrect = $chosenIndex !== null
                && $chosenIndex === $question->correct_option_index;

            /*
             * Scored from the CLIENT's reported time, which is the whole
             * reason casual results are labelled self-reported (R6.5, R9.4).
             * A client that reports 0 ms on every question scores full marks.
             * That was already true of casual timing before Phase 12; what is
             * new is that timing now moves the score rather than only the
             * verdict, so the label matters more, not less. Strict mode exists
             * for anyone who wants a number nobody can fake.
             */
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

        /*
         * The log must cover the whole quiz. Under sudden death an incomplete
         * log was legitimate when it carried a reason for stopping; now that
         * nothing stops a run early, a short log can only mean a client that
         * dropped questions — including dropping the ones it got wrong.
         */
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
                // Casual play is self-checked, so the client already knows
                // which option it picked; nothing extra is echoed back, and
                // the correct answer is never revealed.
                ...$stats,
            ];
        });
    }

    /**
     * The client's reported time for one answer, in seconds.
     *
     * Clamped only against absurd values, since a negative or week-long
     * duration is a bug rather than a claim. `Scoring` clamps the resulting
     * fraction again at both ends, so neither can push a score out of range.
     *
     * @param  array<string, mixed>  $entry
     */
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
            // Client-reported for casual. Clamped only against absurd values,
            // since a negative or week-long duration is a bug, not a claim.
            'time_ms' => max(0, min((int) ($entry['time_ms'] ?? 0), 600_000)),
            'points' => $points,
        ];
    }
}
