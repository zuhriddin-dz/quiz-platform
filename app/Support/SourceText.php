<?php

declare(strict_types=1);

namespace App\Support;

use App\Exceptions\QuizGenerationException;
use Illuminate\Http\UploadedFile;
use Smalot\PdfParser\Parser as PdfParser;
use Throwable;

/**
 * R11.1 — turn whatever the creator attached into plain text for the model.
 *
 * Nothing is stored. The file is read, reduced to text, truncated, used for
 * one request and dropped; `storage/` never sees it. That is deliberate — a
 * creator's source material may be someone else's copyrighted textbook, and
 * this app has no business keeping a copy of it.
 *
 * Two things this class is careful about:
 *
 * 1. The extension is NOT trusted as proof of type. A `.txt` holding a JPEG
 *    is rejected by the NUL-byte check below, not by its name. The extension
 *    only chooses which reader to try.
 *
 * 2. Everything leaving here is valid UTF-8 and within the configured
 *    character budget, because both are cost ceilings as well as correctness
 *    ones: the budget caps the bill, and invalid UTF-8 makes the JSON request
 *    body unencodable.
 */
final class SourceText
{
    /** Read as plain text, whatever is inside. */
    public const TEXT_EXTENSIONS = ['txt', 'md', 'markdown', 'text', 'csv', 'tsv', 'log'];

    public const PDF_EXTENSIONS = ['pdf'];

    /** Below this there is nothing to write questions from. */
    private const MIN_CHARACTERS = 120;

    /**
     * @return list<string>
     */
    public static function acceptedExtensions(): array
    {
        return [...self::TEXT_EXTENSIONS, ...self::PDF_EXTENSIONS];
    }

    /**
     * Whether this server can read PDFs at all.
     *
     * `smalot/pdfparser` is a composer dependency, but the check is at runtime
     * so the app still boots and the test suite still passes on a checkout
     * where composer has not been re-run yet. Without it, .txt and .md keep
     * working and a PDF gets a plain explanation (R11.5).
     */
    public static function supportsPdf(): bool
    {
        return class_exists(PdfParser::class);
    }

    /**
     * @throws QuizGenerationException
     */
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

    /**
     * @throws QuizGenerationException
     */
    private static function readPlainText(UploadedFile $file): string
    {
        $contents = @file_get_contents($file->getRealPath());

        if ($contents === false) {
            throw QuizGenerationException::unreadableFile(
                mb_strtolower($file->getClientOriginalExtension()),
            );
        }

        /*
         * A NUL byte means this is not text, whatever the extension claimed.
         * Only the first chunk is checked: that is enough to tell a document
         * from an image or an archive, and scanning a 4 MB string for it is
         * wasted work.
         */
        if (str_contains(substr($contents, 0, 8192), "\0")) {
            throw QuizGenerationException::unreadableFile(
                mb_strtolower($file->getClientOriginalExtension()),
            );
        }

        return $contents;
    }

    /**
     * @throws QuizGenerationException
     */
    private static function readPdf(UploadedFile $file): string
    {
        if (! self::supportsPdf()) {
            throw QuizGenerationException::pdfSupportMissing();
        }

        try {
            $text = (new PdfParser())->parseFile($file->getRealPath())->getText();
        } catch (Throwable) {
            /*
             * Encrypted, malformed, or a scan with no text layer. All three
             * look the same from here and have the same answer for the
             * creator: paste the text instead.
             */
            throw QuizGenerationException::unreadableFile('pdf');
        }

        return $text;
    }

    /**
     * Normalise to UTF-8 and squeeze out the noise a PDF extraction leaves
     * behind. Blank-line structure is kept to one blank line, because
     * paragraph boundaries are a real signal about what belongs together.
     */
    public static function clean(string $text): string
    {
        if (! mb_check_encoding($text, 'UTF-8')) {
            // Latin-1 is the overwhelmingly common case for a non-UTF-8 text
            // file, and the conversion never fails, so there is no branch for
            // "some other encoding" to take.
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

    /**
     * Truncate to the configured budget, at the last paragraph or sentence
     * boundary inside it so the model is not handed half a sentence.
     */
    public static function truncate(string $text, ?int $limit = null): string
    {
        $limit = $limit ?? (int) config('openai.generation.max_source_characters');

        if ($limit <= 0 || mb_strlen($text) <= $limit) {
            return $text;
        }

        $cut = mb_substr($text, 0, $limit);

        foreach (["\n\n", ". ", ".\n", "\n"] as $boundary) {
            $at = mb_strrpos($cut, $boundary);

            // Only honour a boundary in the last fifth, so a source with no
            // punctuation is not cut back to almost nothing.
            if ($at !== false && $at > (int) ($limit * 0.8)) {
                return rtrim(mb_substr($cut, 0, $at + mb_strlen($boundary)));
            }
        }

        return rtrim($cut);
    }
}
