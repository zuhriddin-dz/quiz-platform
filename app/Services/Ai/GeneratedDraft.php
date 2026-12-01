<?php

declare(strict_types=1);

namespace App\Services\Ai;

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

    public function notice(): ?string
    {
        if ($this->dropped === 0) {
            return null;
        }

        return trans_choice('app.flash.dropped', $this->dropped, [
            'count' => $this->dropped,
            'reasons' => implode('; ', $this->reasons),
        ]);
    }
}
