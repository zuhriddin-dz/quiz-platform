<?php

declare(strict_types=1);

namespace App\Http\Requests\Studio;

use App\Enums\QuizMode;
use App\Models\Quiz;
use App\Support\SourceText;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * R11.1 — what may be asked of the generator.
 *
 * The quiz's own fields (mode, timer) are chosen by the creator here rather
 * than by the model, because both are play mechanics rather than content: the
 * model has no way to know whether this quiz should be refereed by the server
 * or whether six seconds is right for the audience. Only the title,
 * description and questions are generated.
 */
final class GenerateQuizRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Quiz::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $generation = config('openai.generation');

        return [
            /*
             * Either of these is enough on its own, which is why both are
             * nullable here and the pairing is checked in withValidator():
             * "required_without" on both would produce two error messages for
             * one mistake, on fields the creator may not have been looking at.
             */
            'brief' => ['nullable', 'string', 'max:'.$generation['max_prompt_characters']],

            'source' => [
                'nullable',
                'file',
                'max:'.$generation['max_upload_kilobytes'],
                /*
                 * The extension list is the gate, not the MIME type. A .md
                 * file is reported as text/plain by some browsers and
                 * text/markdown by others, and a .csv frequently arrives as
                 * application/vnd.ms-excel — a MIME rule would reject files
                 * this app can read perfectly well. The extension only picks
                 * the reader; SourceText then proves the bytes really are
                 * text before any of them are used.
                 */
                'extensions:'.implode(',', SourceText::acceptedExtensions()),
            ],

            'question_count' => [
                'required',
                'integer',
                'min:'.$generation['min_questions'],
                'max:'.$generation['max_questions'],
            ],

            // Not generated: see the class docblock.
            'mode' => ['required', Rule::enum(QuizMode::class)],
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

    /**
     * @return array<string, string>
     */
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
