/**
 * The same arithmetic as app/Support/Scoring.php, for the score shown while a
 * run is in progress. The constants arrive on the start payload rather than
 * being repeated here.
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
