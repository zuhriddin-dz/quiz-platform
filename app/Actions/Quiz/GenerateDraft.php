<?php

declare(strict_types=1);

namespace App\Actions\Quiz;

use App\Models\Quiz;
use App\Models\User;
use App\Services\Ai\GeneratedDraft;
use Illuminate\Support\Facades\DB;

final class GenerateDraft
{
    public function __construct(
        private readonly SyncQuestions $syncQuestions,
    ) {}

    public function handle(
        User $user,
        GeneratedDraft $draft,
        int $secondsPerQuestion,
    ): Quiz {
        return DB::transaction(function () use ($user, $draft, $secondsPerQuestion): Quiz {
            $quiz = $user->quizzes()->create([
                'title' => $draft->title,
                'description' => $draft->description === '' ? null : $draft->description,
                'seconds_per_question' => $secondsPerQuestion,
            ]);

            $this->syncQuestions->handle($quiz, $draft->questions);

            return $quiz;
        });
    }
}
