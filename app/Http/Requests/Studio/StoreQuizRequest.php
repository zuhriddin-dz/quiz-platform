<?php

declare(strict_types=1);

namespace App\Http\Requests\Studio;

use App\Models\Quiz;
use Illuminate\Foundation\Http\FormRequest;

final class StoreQuizRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Quiz::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'seconds_per_question' => ['required', 'integer', 'min:2', 'max:10'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'seconds_per_question.min' => 'The timer must be at least 2 seconds.',
            'seconds_per_question.max' => 'The timer cannot be longer than 10 seconds.',
        ];
    }
}
