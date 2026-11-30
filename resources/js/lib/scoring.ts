/**
 * R12.2 — what one answer is worth, in the browser.
 *
 * This is the same arithmetic as `App\Support\Scoring`, and it has to stay
 * that way: casual mode has no round trip per answer (R6.2), so the number the
 * player sees is computed here and the server re-scores the whole log from the
 * same rule on submit. If the two disagree by a point, the player watches
 * their total change at the end of the run.
 *
 * The CONSTANTS are not duplicated. They arrive on the run's start payload
 * from `config/quiz.php`, which is the one place they live — so a change there
 * reaches both sides, and nobody has to remember this file exists.
 *
 *     points = round(MAX × (BASE + (1 − BASE) × remaining))
 */

/**
 * The fraction of the timer still unspent, clamped to 0..1.
 *
 * The clamp is load-bearing, not defensive tidiness. In strict mode an answer
 * inside the grace window arrives with elapsed time GREATER than the limit and
 * is still correct (R5.3), which would otherwise go negative and score below
 * the floor; a clock that jumped backwards would go above 1 and score over the
 * maximum.
 */
export function remainingFraction(elapsedSeconds: number, limitSeconds: number): number {
    if (limitSeconds <= 0) {
        return 0;
    }

    return Math.max(0, Math.min(1, 1 - elapsedSeconds / limitSeconds));
}

export function pointsFor(correct: boolean, elapsedSeconds: number, limitSeconds: number, maxPoints: number, baseFraction: number): number {
    if (!correct) {
        return 0;
    }

    return Math.round(maxPoints * (baseFraction + (1 - baseFraction) * remainingFraction(elapsedSeconds, limitSeconds)));
}
