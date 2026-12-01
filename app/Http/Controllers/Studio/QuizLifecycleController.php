<?php

declare(strict_types=1);

namespace App\Http\Controllers\Studio;

use App\Actions\Quiz\DuplicateQuiz;
use App\Actions\Quiz\PublishQuiz;
use App\Actions\Quiz\UnpublishQuiz;
use App\Http\Requests\Studio\PublishQuizRequest;
use App\Models\Quiz;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class QuizLifecycleController
{
    public function publish(PublishQuizRequest $request, Quiz $quiz, PublishQuiz $publishQuiz): RedirectResponse
    {
        $publishQuiz->handle($quiz, $request->boolean('is_listed'));

        return redirect()
            ->route('studio.index')
            ->with('status', __($quiz->is_listed
                ? 'app.flash.published_listed'
                : 'app.flash.published_unlisted'));
    }

    public function unpublish(Request $request, Quiz $quiz, UnpublishQuiz $unpublishQuiz): RedirectResponse
    {
        abort_unless($request->user()->can('unpublish', $quiz), 403);

        $unpublishQuiz->handle($quiz);

        return redirect()
            ->route('studio.index')
            ->with('status', __('app.flash.unpublished'));
    }

    public function duplicate(Request $request, Quiz $quiz, DuplicateQuiz $duplicateQuiz): RedirectResponse
    {
        abort_unless($request->user()->can('duplicate', $quiz), 403);

        $copy = $duplicateQuiz->handle($quiz);

        return redirect()
            ->route('studio.quizzes.edit', $copy)
            ->with('status', __('app.flash.duplicated'));
    }

    public function destroy(Request $request, Quiz $quiz): RedirectResponse
    {
        abort_unless($request->user()->can('delete', $quiz), 403);

        $quiz->delete();

        return redirect()
            ->route('studio.index')
            ->with('status', __('app.flash.draft_deleted'));
    }
}
