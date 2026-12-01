<?php

declare(strict_types=1);

namespace App\Http\Requests\Studio;

use App\Models\Question;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateQuizRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('quiz'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'seconds_per_question' => ['required', 'integer', 'min:2', 'max:10'],

            'questions' => ['present', 'array', 'max:15'],

            'questions.*.id' => ['nullable', 'integer'],
            'questions.*.prompt' => ['nullable', 'string', 'max:200'],

            'questions.*.options' => ['present', 'array', 'max:'.Question::OPTION_COUNT],
            'questions.*.options.*' => ['nullable', 'string', 'max:80'],

            'questions.*.correct_option_index' => [
                'nullable', 'integer', 'min:0', 'max:'.(Question::OPTION_COUNT - 1),
            ],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'questions.*.prompt' => 'question',
            'questions.*.options.*' => 'option',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'questions.max' => 'A quiz cannot have more than 15 questions.',
            'questions.*.options.max' => 'A question has exactly 4 options.',
        ];
    }
}
