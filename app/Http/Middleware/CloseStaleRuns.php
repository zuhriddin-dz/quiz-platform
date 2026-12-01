<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\QuizStatus;
use App\Enums\RunStatus;
use App\Models\QuizRun;
use App\Support\GuestToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class CloseStaleRuns
{
    public function handle(Request $request, Closure $next): Response
    {
        $this->close($request);

        return $next($request);
    }

    private function close(Request $request): void
    {
        $user = $request->user();
        $guestToken = GuestToken::fromRequest($request);

        if ($user === null && $guestToken === null) {
            return;
        }

        $staleIds = QuizRun::query()
            ->select('quiz_runs.id')
            ->join('quizzes', 'quizzes.id', '=', 'quiz_runs.quiz_id')
            ->where('quiz_runs.status', RunStatus::InProgress->value)
            ->where('quizzes.status', '!=', QuizStatus::Published->value)
            ->when(
                $user !== null,
                fn ($query) => $query
                    ->where('quiz_runs.user_id', $user->id)
                    // Never the creator's own test runs.
                    ->where('quizzes.user_id', '!=', $user->id),
                fn ($query) => $query->where('quiz_runs.guest_token', $guestToken),
            )
            ->pluck('quiz_runs.id');

        if ($staleIds->isEmpty()) {
            return;
        }

        QuizRun::whereKey($staleIds)->update([
            'status' => RunStatus::Abandoned->value,
            'finished_at' => now(),
        ]);
    }
}
