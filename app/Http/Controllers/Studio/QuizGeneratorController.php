<?php

declare(strict_types=1);

namespace App\Http\Controllers\Studio;

use App\Actions\Quiz\GenerateDraft;
use App\Exceptions\QuizGenerationException;
use App\Http\Requests\Studio\GenerateQuizRequest;
use App\Services\Ai\QuizGenerator;
use App\Support\SourceText;
use Illuminate\Http\RedirectResponse;

final class QuizGeneratorController
{
    public function __construct(
        private readonly QuizGenerator $generator,
    ) {}

    public function create(): RedirectResponse
    {
        $this->abortUnlessAvailable();

        return redirect()->route('studio.index');
    }

    public function store(
        GenerateQuizRequest $request,
        GenerateDraft $generateDraft,
    ): RedirectResponse {
        $this->abortUnlessAvailable();

        try {
            $source = $request->hasFile('source')
                ? SourceText::fromUpload($request->file('source'))
                : null;

            $draft = $this->generator->generate(
                brief: $request->validated('brief'),
                source: $source,
                count: (int) $request->validated('question_count'),
            );
        } catch (QuizGenerationException $exception) {
            return back()
                ->withInput($request->except('source'))
                ->withErrors(['generate' => $exception->getMessage()]);
        }

        $quiz = $generateDraft->handle(
            user: $request->user(),
            draft: $draft,
            secondsPerQuestion: (int) $request->validated('seconds_per_question'),
        );

        return redirect()
            ->route('studio.quizzes.edit', $quiz)
            ->with('status', $this->summary($draft->count(), $draft->notice()));
    }

    private function abortUnlessAvailable(): void
    {
        abort_unless($this->generator->isConfigured(), 404);
    }

    private function summary(int $count, ?string $notice): string
    {
        $message = trans_choice('app.flash.drafted', $count, ['count' => $count]);

        return $notice === null ? $message : $message.' '.$notice;
    }
}
