<?php

declare(strict_types=1);

namespace App\Actions\Run;

use App\Enums\RunStatus;
use App\Models\QuizRun;
use App\Models\QuizUserStat;
use Illuminate\Support\Facades\DB;

/**
 * R5.11 + R12.4 — end-of-run bookkeeping, in one transaction.
 *
 * Three writes that must all land or none:
 *   1. the run's own status, score and finished_at
 *   2. the quiz's cached sums — but only if the runner is NOT the creator
 *   3. a quiz_user_stats upsert — only for signed-in players
 *
 * The creator exclusion is the subtle one. A creator test-playing their own
 * quiz would otherwise drag the public average score around, and they are the
 * one person guaranteed to know the answers.
 *
 * Phase 12 collapsed `pass()` and `fail()` into one `complete()`. There is no
 * verdict any more: a run that reached the end is finished, and how well it
 * went is its score. Casual mode reuses this unchanged — the bookkeeping does
 * not care how correctness was decided.
 */
final class FinishRun
{
    /**
     * @param  int  $score  points earned across the whole run
     * @param  int  $maxScore  what the run was out of
     * @param  int  $correctCount  how many questions were answered correctly
     * @return array{attempt: int|null, best_score: int|null, is_best: bool}
     */
    public function complete(QuizRun $run, int $score, int $maxScore, int $correctCount): array
    {
        return DB::transaction(function () use ($run, $score, $maxScore, $correctCount): array {
            // ---------------------------------------------------------- 1
            $run->status = RunStatus::Completed;
            $run->score = $score;
            $run->max_score = $maxScore;
            $run->correct_count = $correctCount;
            $run->finished_at = now();
            // A finished run has no live question.
            $run->current_issued_at = null;
            $run->save();

            $quiz = $run->quiz;
            $isCreatorsOwnRun = $run->user_id !== null && $run->user_id === $quiz->user_id;

            // ---------------------------------------------------------- 2
            // Sums rather than an average, so a finished run is one increment
            // inside this transaction instead of a recomputation over every
            // run the quiz has ever had.
            if (! $isCreatorsOwnRun) {
                $quiz->increment('runs_count');
                $quiz->increment('score_sum', $score);
                $quiz->increment('max_score_sum', $maxScore);
            }

            // ---------------------------------------------------------- 3
            // Guests have no stats row, which is why their history cannot be
            // migrated at signup — there is nowhere to move it to.
            if ($run->user_id === null) {
                return ['attempt' => null, 'best_score' => null, 'is_best' => false];
            }

            $stat = QuizUserStat::firstOrNew([
                'user_id' => $run->user_id,
                'quiz_id' => $run->quiz_id,
            ]);

            $previousBest = $stat->best_score ?? 0;

            $stat->attempts = ($stat->attempts ?? 0) + 1;
            // A running maximum, never recomputed by scanning runs.
            $stat->best_score = max($previousBest, $score);
            // Always this run's maximum, not a running max: a republished quiz
            // of a different length should describe the best score it holds,
            // and the best score is from the most recent run whenever it moved.
            $stat->max_score = $maxScore;
            $stat->last_played_at = now();
            $stat->save();

            return [
                'attempt' => $stat->attempts,
                'best_score' => $stat->best_score,
                /*
                 * Strictly greater, and only when something was scored. A
                 * first run of 0 is not a personal best worth celebrating, and
                 * equalling a previous best is not a new one.
                 */
                'is_best' => $score > $previousBest && $score > 0,
            ];
        });
    }
}
