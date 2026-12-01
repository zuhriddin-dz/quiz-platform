<?php

declare(strict_types=1);

namespace App\Support;

use App\Exceptions\QuizGenerationException;
use Illuminate\Http\UploadedFile;
use Smalot\PdfParser\Parser as PdfParser;
use Throwable;

/** Turns an uploaded file into plain text for the generator, or refuses it. */
final class SourceText
{
    /** Read as plain text, whatever is inside. */
    public const TEXT_EXTENSIONS = ['txt', 'md', 'markdown', 'text', 'csv', 'tsv', 'log'];

    public const PDF_EXTENSIONS = ['pdf'];

    /** Below this there is nothing to write questions from. */
    private const MIN_CHARACTERS = 120;

    /** @return list<string> */
    public static function acceptedExtensions(): array
    {
        return [...self::TEXT_EXTENSIONS, ...self::PDF_EXTENSIONS];
    }

    public static function supportsPdf(): bool
    {
        return class_exists(PdfParser::class);
    }

    /** @throws QuizGenerationException */
    public static function fromUpload(UploadedFile $file): string
    {
        $extension = mb_strtolower($file->getClientOriginalExtension());

        $text = match (true) {
            in_array($extension, self::PDF_EXTENSIONS, strict: true) => self::readPdf($file),
            in_array($extension, self::TEXT_EXTENSIONS, strict: true) => self::readPlainText($file),
            default => throw QuizGenerationException::unreadableFile($extension),
        };

        $text = self::clean($text);

        if (mb_strlen($text) < self::MIN_CHARACTERS) {
            throw QuizGenerationException::sourceTooShort();
        }

        return self::truncate($text);
    }

    /** @throws QuizGenerationException */
    private static function readPlainText(UploadedFile $file): string
    {
        $contents = @file_get_contents($file->getRealPath());

        if ($contents === false) {
            throw QuizGenerationException::unreadableFile(
                mb_strtolower($file->getClientOriginalExtension()),
            );
        }

        if (str_contains(substr($contents, 0, 8192), "\0")) {
            throw QuizGenerationException::unreadableFile(
                mb_strtolower($file->getClientOriginalExtension()),
            );
        }

        return $contents;
    }

    /** @throws QuizGenerationException */
    private static function readPdf(UploadedFile $file): string
    {
        if (! self::supportsPdf()) {
            throw QuizGenerationException::pdfSupportMissing();
        }

        try {
            $text = (new PdfParser)->parseFile($file->getRealPath())->getText();
        } catch (Throwable) {
            throw QuizGenerationException::unreadableFile('pdf');
        }

        return $text;
    }

    public static function clean(string $text): string
    {
        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'ISO-8859-1');
        }

        // Drop control characters except tab and newline.
        $text = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text);

        $text = str_replace(["\r\n", "\r"], "\n", $text);

        // Runs of spaces/tabs collapse; three or more newlines become two.
        $text = (string) preg_replace('/[ \t]+/u', ' ', $text);
        $text = (string) preg_replace('/\n{3,}/u', "\n\n", $text);
        $text = (string) preg_replace('/ *\n */u', "\n", $text);

        return trim($text);
    }

    public static function truncate(string $text, ?int $limit = null): string
    {
        $limit = $limit ?? (int) config('openai.generation.max_source_characters');

        if ($limit <= 0 || mb_strlen($text) <= $limit) {
            return $text;
        }

        $cut = mb_substr($text, 0, $limit);

        foreach (["\n\n", '. ', ".\n", "\n"] as $boundary) {
            $at = mb_strrpos($cut, $boundary);

            if ($at !== false && $at > (int) ($limit * 0.8)) {
                return rtrim(mb_substr($cut, 0, $at + mb_strlen($boundary)));
            }
        }

        return rtrim($cut);
    }
}
