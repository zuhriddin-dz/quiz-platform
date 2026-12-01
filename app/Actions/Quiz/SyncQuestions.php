<?php

declare(strict_types=1);

namespace App\Actions\Quiz;

use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Support\Facades\DB;

final class SyncQuestions
{
    /** @param  array<int, array<string, mixed>>  $payload */
    public function handle(Quiz $quiz, array $payload): void
    {
        DB::transaction(function () use ($quiz, $payload): void {
            $existingIds = $quiz->questions()->pluck('id')->all();
            $keptIds = [];

            foreach (array_values($payload) as $index => $row) {
                $attributes = [
                    'position' => $index + 1,
                    'prompt' => $this->text($row['prompt'] ?? null),
                    'options' => $this->options($row['options'] ?? []),
                    'correct_option_index' => $this->correctIndex($row['correct_option_index'] ?? null),
                ];

                $id = isset($row['id']) ? (int) $row['id'] : null;

                if ($id !== null && in_array($id, $existingIds, strict: true)) {
                    $quiz->questions()->whereKey($id)->update($attributes);
                    $keptIds[] = $id;

                    continue;
                }

                $keptIds[] = $quiz->questions()->create($attributes)->id;
            }

            $removed = array_diff($existingIds, $keptIds);

            if ($removed !== []) {
                Question::whereKey($removed)->delete();
            }
        });
    }

    private function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    /** @return array<int, string> */
    private function options(mixed $value): array
    {
        $options = is_array($value) ? array_values($value) : [];

        $options = array_map(
            fn (mixed $option): string => $this->text($option),
            array_slice($options, 0, Question::OPTION_COUNT),
        );

        return array_pad($options, Question::OPTION_COUNT, '');
    }

    private function correctIndex(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $index = (int) $value;

        return $index >= 0 && $index < Question::OPTION_COUNT ? $index : null;
    }
}
