<?php

declare(strict_types=1);

namespace App\Actions\Quiz;

use App\Enums\QuizMode;
use App\Models\Quiz;
use App\Models\User;
use App\Services\Ai\GeneratedDraft;
use Illuminate\Support\Facades\DB;

/**
 * R11.2 — store a generated draft.
 *
 * A DRAFT, always. Nothing here publishes, and nothing here may: the generated
 * questions have never been read by a human, and R4.2 makes publishing
 * permanent. The creator reviews them in the editor and publishes themselves,
 * which is the same path a hand-written quiz takes — generation changes where
 * the questions came from, not what happens to them next.
 *
 * `SyncQuestions` writes the rows rather than this action doing it directly,
 * so generated questions land through exactly the same code as typed ones:
 * same position numbering, same four-slot padding, same handling of a missing
 * correct answer. One writer, so there is nothing for the two paths to
 * disagree about.
 */
final class GenerateDraft
{
    public function __construct(
        private readonly SyncQuestions $syncQuestions,
    ) {}

    public function handle(
        User $user,
        GeneratedDraft $draft,
        QuizMode $mode,
        int $secondsPerQuestion,
    ): Quiz {
        return DB::transaction(function () use ($user, $draft, $mode, $secondsPerQuestion): Quiz {
            $quiz = $user->quizzes()->create([
                'title' => $draft->title,
                // The column is nullable and the editor shows an empty
                // textarea for null; storing '' would be the same thing said
                // two ways.
                'description' => $draft->description === '' ? null : $draft->description,
                'mode' => $mode,
                'seconds_per_question' => $secondsPerQuestion,
            ]);

            $this->syncQuestions->handle($quiz, $draft->questions);

            return $quiz;
        });
    }
}
