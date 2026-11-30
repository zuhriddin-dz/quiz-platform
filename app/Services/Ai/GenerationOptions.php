<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Support\SourceText;

/**
 * What the browser needs to draw the generator's controls.
 *
 * One place, because the composer now lives on the Studio index and the POST
 * endpoint validates against the same numbers. A form offering fifteen
 * questions to an endpoint that caps at ten is a bug the user discovers by
 * being refused.
 */
final class GenerationOptions
{
    /**
     * @return array<string, mixed>
     */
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

            /*
             * Built from SourceText rather than written out here, so the file
             * picker can never offer something the extractor would refuse.
             * PDF depends on a composer package being installed, so it is
             * reported separately.
             */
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
