<?php

declare(strict_types=1);

namespace App\Services\Ai;

/**
 * R11.3 — what came back from one generation, after validation.
 *
 * `questions` is already in the shape `SyncQuestions` expects, so the action
 * that stores it does no reshaping. `dropped` and `reasons` are the honest
 * part: a creator who asked for 10 and got 8 is told so, and told why, rather
 * than being left to count rows in the editor.
 */
final readonly class GeneratedDraft
{
    /**
     * @param  list<array{id: null, prompt: string, options: list<string>, correct_option_index: int}>  $questions
     * @param  list<string>  $reasons
     */
    public function __construct(
        public string $title,
        public string $description,
        public array $questions,
        public int $dropped,
        public array $reasons,
    ) {}

    public function count(): int
    {
        return count($this->questions);
    }

    /**
     * One sentence for the flash message, or null when there is nothing worth
     * saying beyond the question count.
     */
    public function notice(): ?string
    {
        if ($this->dropped === 0) {
            return null;
        }

        return sprintf(
            '%d question%s dropped (%s). Add replacements in the editor.',
            $this->dropped,
            $this->dropped === 1 ? ' was' : 's were',
            implode('; ', $this->reasons),
        );
    }
}
