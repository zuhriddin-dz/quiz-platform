<?php

declare(strict_types=1);

namespace App\Enums;

enum RunStatus: string
{
    case InProgress = 'in_progress';

    /** Every question was answered, or timed out, or lost to a hidden tab. */
    case Completed = 'completed';

    case Abandoned = 'abandoned';

    public function isFinished(): bool
    {
        return $this !== self::InProgress;
    }

    public function isCounted(): bool
    {
        return $this === self::Completed;
    }
}
