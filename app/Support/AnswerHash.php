<?php

declare(strict_types=1);

namespace App\Support;

/**
 * SHA-256 of a per-run salt, a question id and the correct option's text.
 *
 * The browser is sent the hashes, never the answers, so it can resolve a click
 * with no round trip and still cannot read the key off the page. The server
 * re-checks every answer when the run is submitted.
 */
final class AnswerHash
{
    public static function for(string $salt, int $questionId, string $correctOptionText): string
    {
        return hash('sha256', $salt.':'.$questionId.':'.$correctOptionText);
    }

    public static function generateSalt(): string
    {
        return bin2hex(random_bytes(16));
    }
}
