<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * R12.1 — a run is in progress, completed, or abandoned.
 *
 * `Passed` and `Failed` are gone. They encoded sudden death: a run ended the
 * moment it went wrong, so its status WAS its verdict. Runs now play to the
 * end and carry a score instead, and a run that finished is simply completed
 * — how well it went is `score`, not `status`.
 */
enum RunStatus: string
{
    case InProgress = 'in_progress';

    /** Every question was answered, or timed out, or lost to a hidden tab. */
    case Completed = 'completed';

    /**
     * Set when a run is superseded — the same player started a new run on the
     * same quiz (R5.1) — or when the quiz was unpublished under them (R4.4).
     * Abandoned runs never count toward a quiz's public stats.
     */
    case Abandoned = 'abandoned';

    public function isFinished(): bool
    {
        return $this !== self::InProgress;
    }

    /**
     * Only a run that ran to the end counts toward `runs_count` and the score
     * sums (R5.11). An abandoned run is not a play.
     */
    public function isCounted(): bool
    {
        return $this === self::Completed;
    }
}
