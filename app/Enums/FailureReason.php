<?php

declare(strict_types=1);

namespace App\Enums;

enum FailureReason: string
{
    case WrongAnswer = 'wrong_answer';
    case Timeout = 'timeout';

    /** The tab was hidden while a question was showing and its timer ran. */
    case FocusLost = 'focus_lost';

    public function playerMessage(): ?string
    {
        return match ($this) {
            self::WrongAnswer => null,
            self::Timeout => "Time's up",
            self::FocusLost => 'Tab left',
        };
    }

    public function hasChosenOption(): bool
    {
        return $this === self::WrongAnswer;
    }
}
