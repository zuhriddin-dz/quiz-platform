<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\Question;

/** Drops generated questions that break the rules for a quiz question. */
final class NormaliseQuestions
{
    public const MAX_PROMPT_LENGTH = 200;

    public const MAX_OPTION_LENGTH = 80;

    /**
     * @param  array<mixed>  $rows  the decoded `questions` array
     * @return array{questions: list<array{id: null, prompt: string, options: list<string>, correct_option_index: int}>, dropped: int, reasons: list<string>}
     */
    public function handle(array $rows, int $max): array
    {
        $questions = [];
        $reasons = [];
        $dropped = 0;

        foreach ($rows as $row) {
            if (count($questions) >= $max) {
                break;
            }

            if (! is_array($row)) {
                $dropped++;
                $reasons['shape'] = __('app.ai.drop.shape');

                continue;
            }

            $failure = $this->validate($row);

            if ($failure !== null) {
                $dropped++;
                $reasons[$failure[0]] = $failure[1];

                continue;
            }

            $questions[] = [
                // Always a new row: nothing generated has a stored id yet.
                'id' => null,
                'prompt' => trim((string) $row['prompt']),
                'options' => array_map(
                    static fn (mixed $option): string => trim((string) $option),
                    array_values($row['options']),
                ),
                'correct_option_index' => (int) $row['correct_option_index'],
            ];
        }

        return [
            'questions' => $questions,
            'dropped' => $dropped,
            'reasons' => array_values($reasons),
        ];
    }

    /**
     * @param  array<mixed>  $row
     * @return array{0: string, 1: string}|null [reason key, creator-facing reason]
     */
    private function validate(array $row): ?array
    {
        $prompt = is_string($row['prompt'] ?? null) ? trim($row['prompt']) : '';

        if ($prompt === '') {
            return ['empty-prompt', __('app.ai.drop.empty_prompt')];
        }

        if (mb_strlen($prompt) > self::MAX_PROMPT_LENGTH) {
            return ['long-prompt', __('app.ai.drop.long_prompt', ['max' => self::MAX_PROMPT_LENGTH])];
        }

        if (! is_array($row['options'] ?? null)) {
            return ['shape', __('app.ai.drop.shape')];
        }

        $options = array_values($row['options']);

        if (count($options) !== Question::OPTION_COUNT) {
            return ['option-count', __('app.ai.drop.option_count')];
        }

        $trimmed = [];

        foreach ($options as $option) {
            if (! is_string($option)) {
                return ['shape', __('app.ai.drop.shape')];
            }

            $option = trim($option);

            if ($option === '') {
                return ['empty-option', __('app.ai.drop.empty_option')];
            }

            if (mb_strlen($option) > self::MAX_OPTION_LENGTH) {
                return ['long-option', __('app.ai.drop.long_option', ['max' => self::MAX_OPTION_LENGTH])];
            }

            $trimmed[] = $option;
        }

        $folded = array_map(static fn (string $o): string => mb_strtolower($o), $trimmed);

        if (count(array_unique($folded)) !== Question::OPTION_COUNT) {
            return ['duplicate-options', __('app.ai.drop.duplicate_options')];
        }

        $index = $row['correct_option_index'] ?? null;

        if (! is_int($index) || $index < 0 || $index >= Question::OPTION_COUNT) {
            return ['bad-index', __('app.ai.drop.bad_index')];
        }

        return null;
    }
}
