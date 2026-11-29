<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\Question;

/**
 * R11.3 — the third layer: every rule the schema could not express, checked
 * in PHP against what actually arrived.
 *
 * This exists because Structured Outputs guarantees shape and nothing else.
 * Strict mode rejects `maxLength`, `minItems` and `maxItems`, so "exactly
 * four options", "all four distinct" and "at most 200 characters" are only
 * ever REQUESTED in the prompt — they are enforced here.
 *
 * The rules are deliberately the same ones `Question::isComplete()` applies
 * at publish time, and the reason is practical rather than tidy: a question
 * that fails them would be stored, counted toward the draft, and then block
 * the publish button with a message the creator cannot act on without
 * finding the offending row by hand. Dropping it here costs the creator one
 * replacement; keeping it costs them a hunt.
 *
 * A dropped question is never silently dropped. Its reason reaches the
 * creator through GeneratedDraft::notice().
 */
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
            /*
             * The cap is applied while iterating rather than afterwards so a
             * model that returns thirty questions costs us thirty validations
             * and not thirty stored rows. Anything past the cap is an excess,
             * not a failure, so it is counted separately from the rejects.
             */
            if (count($questions) >= $max) {
                break;
            }

            if (! is_array($row)) {
                $dropped++;
                $reasons['shape'] = 'wrong shape';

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
            // Keyed while collecting so one reason is reported once however
            // many questions hit it; the keys are internal and go no further.
            'reasons' => array_values($reasons),
        ];
    }

    /**
     * @param  array<mixed>  $row
     * @return array{0: string, 1: string}|null  [reason key, creator-facing reason]
     */
    private function validate(array $row): ?array
    {
        $prompt = is_string($row['prompt'] ?? null) ? trim($row['prompt']) : '';

        if ($prompt === '') {
            return ['empty-prompt', 'an empty question'];
        }

        if (mb_strlen($prompt) > self::MAX_PROMPT_LENGTH) {
            return ['long-prompt', 'a question over '.self::MAX_PROMPT_LENGTH.' characters'];
        }

        if (! is_array($row['options'] ?? null)) {
            return ['shape', 'wrong shape'];
        }

        $options = array_values($row['options']);

        if (count($options) !== Question::OPTION_COUNT) {
            return ['option-count', 'the wrong number of options'];
        }

        $trimmed = [];

        foreach ($options as $option) {
            if (! is_string($option)) {
                return ['shape', 'wrong shape'];
            }

            $option = trim($option);

            if ($option === '') {
                return ['empty-option', 'a blank option'];
            }

            if (mb_strlen($option) > self::MAX_OPTION_LENGTH) {
                return ['long-option', 'an option over '.self::MAX_OPTION_LENGTH.' characters'];
            }

            $trimmed[] = $option;
        }

        /*
         * Distinct after trimming AND case-folding, matching
         * Question::isComplete() exactly. This is the rule the models break
         * most often — two options that differ only in capitalisation look
         * fine in the reply and make the question unanswerable in play.
         */
        $folded = array_map(static fn (string $o): string => mb_strtolower($o), $trimmed);

        if (count(array_unique($folded)) !== Question::OPTION_COUNT) {
            return ['duplicate-options', 'repeated options'];
        }

        $index = $row['correct_option_index'] ?? null;

        if (! is_int($index) || $index < 0 || $index >= Question::OPTION_COUNT) {
            return ['bad-index', 'no valid correct answer'];
        }

        return null;
    }
}
