<?php

declare(strict_types=1);

namespace App\Http\Controllers\Studio;

use App\Actions\Quiz\CheckPublishable;
use App\Actions\Quiz\SyncQuestions;
use App\Http\Requests\Studio\StoreQuizRequest;
use App\Http\Requests\Studio\UpdateQuizRequest;
use App\Models\Quiz;
use App\Services\Ai\GenerationOptions;
use App\Services\Ai\QuizGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class QuizController
{
    public function index(
        Request $request,
        CheckPublishable $checkPublishable,
        QuizGenerator $generator,
    ): Response {
        $quizzes = $request->user()
            ->quizzes()
            ->with('questions')
            ->latest('updated_at')
            ->get()
            ->map(fn (Quiz $quiz): array => [
                'ulid' => $quiz->ulid,
                'id' => $quiz->id,
                'title' => $quiz->title,
                'status' => $quiz->status->value,
                'status_label' => $quiz->status->label(),
                'is_listed' => $quiz->is_listed,
                'seconds_per_question' => $quiz->seconds_per_question,
                'questions_count' => $quiz->questions->count(),
                'runs_count' => $quiz->runs_count,
                'upvotes_count' => $quiz->upvotes_count,
                'published_at' => $quiz->published_at?->toDateString(),

                'can' => [
                    'update' => $request->user()->can('update', $quiz),
                    'publish' => $request->user()->can('publish', $quiz),
                    'unpublish' => $request->user()->can('unpublish', $quiz),
                    'duplicate' => $request->user()->can('duplicate', $quiz),
                    'delete' => $request->user()->can('delete', $quiz),
                    'view_stats' => $request->user()->can('viewStats', $quiz),
                ],

                'publish_blockers' => $request->user()->can('publish', $quiz)
                    ? $checkPublishable->blockers($quiz)
                    : [],
            ]);

        return Inertia::render('studio/Index', [
            'quizzes' => $quizzes,
            'generation' => GenerationOptions::forFrontend($generator),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('studio/Create', [
        ]);
    }

    public function store(StoreQuizRequest $request): RedirectResponse
    {
        $quiz = $request->user()->quizzes()->create($request->validated());

        return redirect()
            ->route('studio.quizzes.edit', $quiz)
            ->with('status', __('app.flash.draft_created'));
    }

    public function edit(Quiz $quiz): Response
    {
        $this->authorizeUpdate($quiz);

        $quiz->load('questions');

        return Inertia::render('studio/Edit', [
            'quiz' => [
                'ulid' => $quiz->ulid,
                'title' => $quiz->title,
                'description' => $quiz->description,
                'seconds_per_question' => $quiz->seconds_per_question,
                'questions' => $quiz->questions->map(fn ($question): array => [
                    'id' => $question->id,
                    'prompt' => $question->prompt,
                    'options' => $question->options,
                    'correct_option_index' => $question->correct_option_index,
                ])->all(),
            ],
            // Phase 4 turns this into the publish button's enabled state.
            'publishable_question_range' => [5, 15],
        ]);
    }

    public function update(
        UpdateQuizRequest $request,
        Quiz $quiz,
        SyncQuestions $syncQuestions,
    ): RedirectResponse {
        $quiz->update($request->safe()->only([
            'title',
            'description',
            'seconds_per_question',
        ]));

        $syncQuestions->handle($quiz, $request->validated('questions'));

        return back()->with('status', __('app.flash.draft_saved'));
    }

    private function authorizeUpdate(Quiz $quiz): void
    {
        abort_unless(request()->user()->can('update', $quiz), 403);
    }
}
