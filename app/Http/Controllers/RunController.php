<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Run\StartCasualRun;
use App\Actions\Run\SubmitCasualRun;
use App\Http\Requests\SubmitCasualRunRequest;
use App\Models\Quiz;
use App\Models\QuizRun;
use App\Support\GuestToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class RunController
{
    public function store(
        Request $request,
        Quiz $quiz,
        StartCasualRun $startCasualRun,
    ): JsonResponse {
        abort_unless($request->user()?->can('view', $quiz) ?? $quiz->status->isPubliclyPlayable(), 403);

        abort_unless($quiz->questions()->exists(), 422, 'This quiz has no questions yet.');

        return response()->json(
            $startCasualRun->handle($quiz, $request->user(), GuestToken::fromRequest($request)),
            201,
        );
    }

    public function submit(
        SubmitCasualRunRequest $request,
        QuizRun $run,
        SubmitCasualRun $submitCasualRun,
    ): JsonResponse {
        // A run is owned either by a signed-in user or by a guest token.
        abort_unless(
            $run->isOwnedBy($request->user(), GuestToken::fromRequest($request)),
            403,
        );

        abort_if($run->status->isFinished(), 409, 'This run has already finished.');

        return response()->json(
            $submitCasualRun->handle($run, $request->answerLog())
        );
    }
}
