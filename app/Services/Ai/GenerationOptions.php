<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Support\SourceText;

/** The limits the composer offers and the endpoint validates, in one place. */
final class GenerationOptions
{
    /** @return array<string, mixed> */
    public static function forFrontend(QuizGenerator $generator): array
    {
        $generation = config('openai.generation');

        return [
            // R11.5 — with no API key the composer is not drawn at all.
            'enabled' => $generator->isConfigured(),

            'default_questions' => $generation['default_questions'],
            'min_questions' => $generation['min_questions'],
            'max_questions' => $generation['max_questions'],
            'max_prompt_characters' => $generation['max_prompt_characters'],
            'max_upload_megabytes' => (int) round($generation['max_upload_kilobytes'] / 1024),

            'accepts' => array_map(
                static fn (string $extension): string => '.'.$extension,
                SourceText::supportsPdf()
                    ? SourceText::acceptedExtensions()
                    : SourceText::TEXT_EXTENSIONS,
            ),
            'supports_pdf' => SourceText::supportsPdf(),
        ];
    }
}
