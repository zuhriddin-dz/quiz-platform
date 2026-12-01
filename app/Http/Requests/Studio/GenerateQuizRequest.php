<?php

declare(strict_types=1);

namespace App\Http\Requests\Studio;

use App\Models\Quiz;
use App\Support\SourceText;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class GenerateQuizRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Quiz::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $generation = config('openai.generation');

        return [
            'brief' => ['nullable', 'string', 'max:'.$generation['max_prompt_characters']],

            'source' => [
                'nullable',
                'file',
                'max:'.$generation['max_upload_kilobytes'],
                'extensions:'.implode(',', SourceText::acceptedExtensions()),
            ],

            'question_count' => [
                'required',
                'integer',
                'min:'.$generation['min_questions'],
                'max:'.$generation['max_questions'],
            ],

            // Not generated: see the class docblock.
            'seconds_per_question' => ['required', 'integer', 'min:2', 'max:10'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $hasBrief = trim((string) $this->input('brief')) !== '';

            if (! $hasBrief && ! $this->hasFile('source')) {
                $validator->errors()->add(
                    'brief',
                    'Describe the quiz you want, attach a file, or both.',
                );
            }
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $generation = config('openai.generation');

        return [
            'source.extensions' => 'Attach a '.implode(', ', array_map(
                static fn (string $extension): string => '.'.$extension,
                SourceText::acceptedExtensions(),
            )).' file.',
            'source.max' => sprintf(
                'That file is too large. The limit is %d MB.',
                (int) round($generation['max_upload_kilobytes'] / 1024),
            ),
            'question_count.min' => sprintf(
                'A quiz needs at least %d questions.',
                $generation['min_questions'],
            ),
            'question_count.max' => sprintf(
                'A quiz can have at most %d questions.',
                $generation['max_questions'],
            ),
        ];
    }
}
