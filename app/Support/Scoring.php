<?php

declare(strict_types=1);

namespace App\Support;

/**
 * What one answer is worth: a floor for being right, the rest for being fast.
 *
 *     points = round(MAX * (BASE + (1 - BASE) * remaining))
 *
 * resources/js/lib/scoring.ts runs the same arithmetic to show a live score;
 * this class is what the stored score is computed from.
 */
final class Scoring
{
    /**
     * @param  bool  $correct  false for a wrong answer, a timeout or a lost tab
     * @param  float  $elapsedSeconds  time from the question being issued to the answer arriving
     * @param  int  $limitSeconds  the quiz's seconds_per_question
     */
    public static function points(bool $correct, float $elapsedSeconds, int $limitSeconds): int
    {
        if (! $correct) {
            return 0;
        }

        return (int) round(self::max() * (self::base() + (1.0 - self::base()) * self::remaining($elapsedSeconds, $limitSeconds)));
    }

    public static function remaining(float $elapsedSeconds, int $limitSeconds): float
    {
        if ($limitSeconds <= 0) {
            return 0.0;
        }

        return max(0.0, min(1.0, 1.0 - ($elapsedSeconds / $limitSeconds)));
    }

    /** What a whole run is out of. */
    public static function maxScore(int $questionCount): int
    {
        return $questionCount * self::max();
    }

    public static function max(): int
    {
        return (int) config('quiz.scoring.points_per_question');
    }

    public static function base(): float
    {
        return (float) config('quiz.scoring.base_fraction');
    }
}
