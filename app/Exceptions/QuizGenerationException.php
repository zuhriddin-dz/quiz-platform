<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class QuizGenerationException extends RuntimeException
{
    /** @var array<string, mixed> */
    public array $context = [];

    /** @param  array<string, mixed>  $context */
    private static function make(string $message, array $context = []): self
    {
        $exception = new self($message);
        $exception->context = $context;

        return $exception;
    }

    public static function notConfigured(): self
    {
        return self::make(__('app.ai.not_configured'));
    }

    public static function noInput(): self
    {
        return self::make(__('app.ai.no_input'));
    }

    public static function unreadableFile(string $extension): self
    {
        return self::make(
            $extension === ''
                ? __('app.ai.unreadable_file_plain')
                : __('app.ai.unreadable_file', ['extension' => '.'.$extension]),
            ['extension' => $extension],
        );
    }

    public static function pdfSupportMissing(): self
    {
        return self::make(__('app.ai.pdf_missing'));
    }

    public static function sourceTooShort(): self
    {
        return self::make(__('app.ai.source_too_short'));
    }

    public static function requestFailed(int $status): self
    {
        $message = match (true) {
            $status === 401 || $status === 403 => __('app.ai.bad_credentials'),
            $status === 429 => __('app.ai.rate_limited'),
            $status >= 500 => __('app.ai.service_trouble'),
            default => __('app.ai.refused_request'),
        };

        return self::make($message, ['status' => $status]);
    }

    public static function connectionFailed(): self
    {
        return self::make(__('app.ai.unreachable'));
    }

    public static function incomplete(?string $reason): self
    {
        return self::make(
            __('app.ai.stopped_early'),
            ['incomplete_reason' => $reason],
        );
    }

    public static function refused(): self
    {
        return self::make(__('app.ai.declined'));
    }

    public static function unreadableResponse(): self
    {
        return self::make(__('app.ai.unreadable_response'));
    }

    public static function nothingUsable(int $dropped): self
    {
        return self::make(
            $dropped === 0
                ? __('app.ai.no_questions')
                : trans_choice('app.ai.all_dropped', $dropped, ['count' => $dropped]),
            ['dropped' => $dropped],
        );
    }
}
