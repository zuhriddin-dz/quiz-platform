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

/**
 * The play loop. These endpoints return JSON, not Inertia pages: the quiz page
 * is an Inertia page, but a run is a sequence of small exchanges inside it, and
 * re-rendering a page per question would make the timing worse and the code
 * stranger.
 *
 * They still live in the web middleware group, because a run's identity is the
 * session (for users) or the guest cookie — not a token.
 *
 * Rate limits on starting runs are Phase 10 (R10.1).
 */
final class RunController
{
    /**
     * R5.1 + R13.1 — POST /q/{quiz}/runs
     *
     * One payload now. The second branch here used to pick between the strict
     * and casual starters off `$quiz->mode`, with a comment explaining that
     * the mode was the quiz's and never the client's, so nobody could ask for
     * the casual payload on a strict quiz and walk away with the answers.
     * There is only one payload left, so there is nothing left to ask for.
     */
    public function store(
        Request $request,
        Quiz $quiz,
        StartCasualRun $startCasualRun,
    ): JsonResponse {
        // Published -> anyone, guests included. Draft or unpublished -> the
        // creator only, which is how test-playing a draft works.
        abort_unless($request->user()?->can('view', $quiz) ?? $quiz->status->isPubliclyPlayable(), 403);

        abort_unless($quiz->questions()->exists(), 422, 'This quiz has no questions yet.');

        return response()->json(
            $startCasualRun->handle($quiz, $request->user(), GuestToken::fromRequest($request)),
            201,
        );
    }

    /**
     * R6.3 — POST /runs/{run}/submit
     *
     * The whole casual run arrives at once. There is no partial submit: a
     * casual run is one exchange out and one back.
     */
    public function submit(
        SubmitCasualRunRequest $request,
        QuizRun $run,
        SubmitCasualRun $submitCasualRun,
    ): JsonResponse {
        // R5.12 applies to every run endpoint, casual included.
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
