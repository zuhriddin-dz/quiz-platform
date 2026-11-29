<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * R11.6 — one exception type for every way generation can fail, carrying a
 * message that is safe to show a creator.
 *
 * The distinction that matters: `$message` is for the human, and the named
 * constructors below are the only place that wording is chosen. Nothing from
 * the API response body is ever put in it — a provider error can contain
 * request echoes, and those could contain the source text. The technical
 * detail goes to the log instead, via `$context`.
 */
final class QuizGenerationException extends RuntimeException
{
    /** @var array<string, mixed> */
    public array $context = [];

    /**
     * @param  array<string, mixed>  $context
     */
    private static function make(string $message, array $context = []): self
    {
        $exception = new self($message);
        $exception->context = $context;

        return $exception;
    }

    public static function notConfigured(): self
    {
        return self::make('AI generation is not set up on this server.');
    }

    public static function noInput(): self
    {
        return self::make('Describe the quiz you want, or attach a file to build it from.');
    }

    public static function unreadableFile(string $extension): self
    {
        return self::make(
            sprintf(
                'That %s file could not be read as text. Try a .txt or .md file, or paste the text into the description instead.',
                $extension === '' ? 'file' : '.'.$extension,
            ),
            ['extension' => $extension],
        );
    }

    public static function pdfSupportMissing(): self
    {
        return self::make(
            'PDF reading is not installed on this server. Paste the text into the description, or attach a .txt or .md file.',
        );
    }

    public static function sourceTooShort(): self
    {
        return self::make('There is not enough text there to build questions from.');
    }

    public static function requestFailed(int $status): self
    {
        $message = match (true) {
            $status === 401 || $status === 403 => 'The AI service rejected this server\'s credentials. Ask an administrator to check the API key.',
            $status === 429 => 'The AI service is rate-limiting us right now. Wait a minute and try again.',
            $status >= 500 => 'The AI service is having trouble. Try again in a moment.',
            default => 'The AI service refused the request. Try again, or simplify what you asked for.',
        };

        return self::make($message, ['status' => $status]);
    }

    public static function connectionFailed(): self
    {
        return self::make('Could not reach the AI service. Check the connection and try again.');
    }

    /**
     * The model stopped before it finished — usually the output token ceiling.
     */
    public static function incomplete(?string $reason): self
    {
        return self::make(
            'The AI stopped partway through. Try asking for fewer questions, or a shorter source.',
            ['incomplete_reason' => $reason],
        );
    }

    /**
     * Structured Outputs guarantees SHAPE, not willingness: the model can
     * still refuse. OpenAI's own guidance is that apps must handle refusals
     * explicitly rather than assume valid JSON.
     */
    public static function refused(): self
    {
        return self::make(
            'The AI declined to write questions from that. Try a different source or a clearer description.',
        );
    }

    public static function unreadableResponse(): self
    {
        return self::make(
            'The AI returned something this app could not read. Try again.',
        );
    }

    public static function nothingUsable(int $dropped): self
    {
        return self::make(
            $dropped === 0
                ? 'The AI returned no questions. Try again with a clearer description.'
                : sprintf(
                    'All %d question%s the AI wrote broke the rules for a quiz question. Try again, or add more detail about the topic.',
                    $dropped,
                    $dropped === 1 ? '' : 's',
                ),
            ['dropped' => $dropped],
        );
    }
}
