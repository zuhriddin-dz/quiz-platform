<?php

declare(strict_types=1);

namespace App\Support;

/**
 * R12.2 — what one answer is worth.
 *
 * The whole rule, in one place, because three callers have to agree on it
 * exactly: `AnswerQuestion` scores a strict answer from the server's clock,
 * `SubmitCasualRun` re-scores a casual log on submit, and the browser shows
 * the player a number the moment they answer. If the browser's arithmetic and
 * the server's disagree by one point, the player watches their score change
 * under them.
 *
 *     points = round(MAX × (BASE + (1 − BASE) × remaining))
 *
 * On a 6-second timer with MAX 20 and BASE 0.70:
 *
 *     instantly      20
 *     after 1s       19
 *     after 3s       17
 *     at the buzzer  14
 *     wrong/late/    0
 *     tab left
 *
 * Why the floor is 0.70 and not 0: a correct answer with a split second left
 * would otherwise be worth the same as a wrong one, which tells a player their
 * knowledge counted for nothing. The floor pays for knowing it; the remaining
 * 30% pays for knowing it fast. Speed is the tiebreaker between players who
 * both know the material, not the thing being measured.
 */
final class Scoring
{
    /**
     * Points for one answer.
     *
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

    /**
     * The fraction of the timer still unspent, clamped to 0..1.
     *
     * Clamping at both ends is load-bearing, not defensive tidiness. A strict
     * answer inside the grace window arrives with `elapsed` slightly GREATER
     * than the limit and is still correct (R5.3), which would otherwise
     * produce a negative term and score below the floor. A casual client can
     * report a negative elapsed time, which would score above the maximum.
     */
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
        return (float) config('quiz.scoring.correct_base_fraction');
    }
}
