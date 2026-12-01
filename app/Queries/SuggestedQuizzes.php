<?php

declare(strict_types=1);

namespace App\Queries;

use App\Enums\QuizStatus;
use App\Models\Quiz;
use App\Models\User;
use App\Support\QuizCardPayload;
use Illuminate\Support\Collection;

/** "Try next": published quizzes the viewer has not already got full marks on. */
final class SuggestedQuizzes
{
    /** @return array<int, array<string, mixed>> card payloads, best first */
    public function for(Quiz $current, ?User $viewer): array
    {
        $candidates = $this->candidates($current, $viewer);

        if ($candidates->isEmpty()) {
            return [];
        }

        $weights = config('quiz.suggestions.weights');
        $neutral = (float) config('quiz.suggestions.neutral_stats_term');

        return $candidates
            ->map(fn (Quiz $candidate): array => [
                'quiz' => $candidate,
                'score' => $this->score($current, $candidate, $weights, $neutral),
            ])
            ->sortByDesc(fn (array $row): array => [
                $row['score'],
                $row['quiz']->upvotes_count,
                $row['quiz']->id,
            ])
            ->values()
            ->pipe(fn (Collection $scored): Collection => $this->capPerCreator($scored))
            ->take((int) config('quiz.suggestions.limit'))
            ->map(fn (array $row): array => QuizCardPayload::from($row['quiz']))
            ->values()
            ->all();
    }

    /** @return Collection<int, Quiz> */
    private function candidates(Quiz $current, ?User $viewer): Collection
    {
        return Quiz::query()
            ->where('status', QuizStatus::Published->value)
            ->where('is_listed', true)
            ->whereKeyNot($current->getKey())
            ->when($viewer !== null, function ($query) use ($viewer): void {
                $query->whereNotExists(function ($sub) use ($viewer): void {
                    $sub->selectRaw('1')
                        ->from('quiz_user_stats')
                        ->whereColumn('quiz_user_stats.quiz_id', 'quizzes.id')
                        ->where('quiz_user_stats.user_id', $viewer->id)
                        ->whereColumn('quiz_user_stats.best_score', '>=', 'quiz_user_stats.max_score')
                        ->where('quiz_user_stats.max_score', '>', 0);
                });
            })
            ->with('creator')
            ->withCount('questions')
            ->orderByRaw('case when user_id = ? then 0 else 1 end', [$current->user_id])
            ->orderByDesc('upvotes_count')
            ->orderByDesc('id')
            ->limit((int) config('quiz.suggestions.candidate_limit'))
            ->get();
    }

    /** @param  array{author: float, stats: float, votes: float}  $weights */
    public function score(Quiz $current, Quiz $candidate, array $weights, float $neutral): float
    {
        $author = $candidate->user_id === $current->user_id ? 1.0 : 0.0;

        $stats = ($current->hasEnoughRuns() && $candidate->hasEnoughRuns())
            ? 1.0 - abs($current->averageScoreFraction() - $candidate->averageScoreFraction())
            : $neutral;

        // log10(1 + x) so zero upvotes contributes zero rather than -INF.
        $votes = log10(1.0 + $candidate->upvotes_count);

        return $weights['author'] * $author
            + $weights['stats'] * $stats
            + $weights['votes'] * $votes;
    }

    /**
     * @param  Collection<int, array{quiz: Quiz, score: float}>  $scored
     * @return Collection<int, array{quiz: Quiz, score: float}>
     */
    private function capPerCreator(Collection $scored): Collection
    {
        $max = (int) config('quiz.suggestions.per_creator');
        $seen = [];

        return $scored->filter(function (array $row) use (&$seen, $max): bool {
            $creatorId = $row['quiz']->user_id;
            $seen[$creatorId] = ($seen[$creatorId] ?? 0) + 1;

            return $seen[$creatorId] <= $max;
        })->values();
    }
}
