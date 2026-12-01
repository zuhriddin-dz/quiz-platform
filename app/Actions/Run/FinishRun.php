<?php

declare(strict_types=1);

namespace App\Actions\Run;

use App\Enums\RunStatus;
use App\Models\QuizRun;
use App\Models\QuizUserStat;
use Illuminate\Support\Facades\DB;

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
            $run->save();

            $quiz = $run->quiz;
            $isCreatorsOwnRun = $run->user_id !== null && $run->user_id === $quiz->user_id;

            if (! $isCreatorsOwnRun) {
                $quiz->increment('runs_count');
                $quiz->increment('score_sum', $score);
                $quiz->increment('max_score_sum', $maxScore);
            }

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
            $stat->max_score = $maxScore;
            $stat->last_played_at = now();
            $stat->save();

            return [
                'attempt' => $stat->attempts,
                'best_score' => $stat->best_score,
                'is_best' => $score > $previousBest && $score > 0,
            ];
        });
    }
}
