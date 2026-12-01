<?php

declare(strict_types=1);

namespace App\Queries;

use App\Enums\RunStatus;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizRun;
use App\Models\QuizUserStat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** A creator's analytics for one quiz: totals, per question, per player. */
final class QuizAnalytics
{
    /** @return array<string, mixed> */
    public function for(Quiz $quiz): array
    {
        $questions = $quiz->questions()->orderBy('position')->get();

        return [
            'totals' => $this->totals($quiz),
            'questions' => $this->perQuestion($quiz, $questions),
            'players' => $this->perPlayer($quiz),
            'guests' => $this->guests($quiz),
        ];
    }

    private function countedRuns(Quiz $quiz): Builder
    {
        return QuizRun::query()
            ->where('quiz_id', $quiz->id)
            ->where('status', RunStatus::Completed->value)
            ->where(function (Builder $query) use ($quiz): void {
                $query->whereNull('user_id')
                    ->orWhere('user_id', '!=', $quiz->user_id);
            });
    }

    /** @return array<string, mixed> */
    private function totals(Quiz $quiz): array
    {
        $runs = $this->countedRuns($quiz)->count();

        // One aggregate rather than three round trips.
        $scores = $this->countedRuns($quiz)
            ->selectRaw('COALESCE(SUM(score), 0) as score_sum')
            ->selectRaw('COALESCE(SUM(max_score), 0) as max_score_sum')
            ->selectRaw('COALESCE(MAX(score), 0) as best_score')
            ->first();

        $users = $this->countedRuns($quiz)
            ->whereNotNull('user_id')
            ->distinct()
            ->count('user_id');

        $guests = $this->countedRuns($quiz)
            ->whereNotNull('guest_token')
            ->distinct()
            ->count('guest_token');

        $scoreSum = (int) $scores->score_sum;
        $maxScoreSum = (int) $scores->max_score_sum;

        return [
            'runs' => $runs,
            'unique_players' => $users + $guests,
            'unique_users' => $users,
            'unique_guests' => $guests,
            'best_score' => (int) $scores->best_score,
            'average_score' => $runs === 0 ? null : (float) ($scoreSum / $runs),
            'average_score_fraction' => $maxScoreSum === 0 ? null : (float) ($scoreSum / $maxScoreSum),
            'max_score' => $runs === 0 ? null : (int) round($maxScoreSum / $runs),
        ];
    }

    /**
     * @param  Collection<int, Question>  $questions
     * @return array<int, array<string, mixed>>
     */
    private function perQuestion(Quiz $quiz, Collection $questions): array
    {
        $aggregates = $this->answerAggregates($quiz)->keyBy('question_id');
        $worstOptions = $this->mostPickedWrongOption($quiz);

        return $questions->map(function (Question $question, int $index) use ($aggregates, $worstOptions): array {
            $row = $aggregates->get($question->id);
            $answers = (int) ($row->answers ?? 0);

            $wrongIndex = $worstOptions[$question->id] ?? null;

            return [
                'position' => $question->position,
                'number' => $index + 1,
                'prompt' => $question->prompt,

                'answers' => $answers,
                'correct' => (int) ($row->correct ?? 0),
                'correct_rate' => $answers === 0 ? null : (float) ((int) $row->correct / $answers),
                'average_time_ms' => $row?->avg_time_ms === null ? null : (int) round((float) $row->avg_time_ms),

                'most_picked_wrong_option' => $wrongIndex === null ? null : [
                    'index' => $wrongIndex['index'],
                    'text' => $question->options[$wrongIndex['index']] ?? '',
                    'picks' => $wrongIndex['picks'],
                ],

                'failures' => [
                    'wrong_answer' => (int) ($row->wrong_answers ?? 0),
                    'timeout' => (int) ($row->timeouts ?? 0),
                    'focus_lost' => (int) ($row->focus_losses ?? 0),
                ],
            ];
        })->all();
    }

    /** @return Collection<int, object> */
    private function answerAggregates(Quiz $quiz): Collection
    {
        return collect(
            DB::table('run_answers')
                ->join('quiz_runs', 'quiz_runs.id', '=', 'run_answers.quiz_run_id')
                ->where('quiz_runs.quiz_id', $quiz->id)
                ->where('quiz_runs.status', RunStatus::Completed->value)
                ->where(function ($query) use ($quiz): void {
                    $query->whereNull('quiz_runs.user_id')
                        ->orWhere('quiz_runs.user_id', '!=', $quiz->user_id);
                })
                ->groupBy('run_answers.question_id')
                ->select([
                    'run_answers.question_id',
                    DB::raw('count(*) as answers'),
                    DB::raw('sum(case when run_answers.is_correct then 1 else 0 end) as correct'),
                    DB::raw('avg(run_answers.time_ms) as avg_time_ms'),
                    DB::raw("sum(case when run_answers.failure_reason = 'wrong_answer' then 1 else 0 end) as wrong_answers"),
                    DB::raw("sum(case when run_answers.failure_reason = 'timeout' then 1 else 0 end) as timeouts"),
                    DB::raw("sum(case when run_answers.failure_reason = 'focus_lost' then 1 else 0 end) as focus_losses"),
                ])
                ->get()
        );
    }

    /** @return array<int, array{index: int, picks: int}> */
    private function mostPickedWrongOption(Quiz $quiz): array
    {
        $rows = DB::table('run_answers')
            ->join('quiz_runs', 'quiz_runs.id', '=', 'run_answers.quiz_run_id')
            ->where('quiz_runs.quiz_id', $quiz->id)
            ->where('quiz_runs.status', RunStatus::Completed->value)
            ->where(function ($query) use ($quiz): void {
                $query->whereNull('quiz_runs.user_id')
                    ->orWhere('quiz_runs.user_id', '!=', $quiz->user_id);
            })
            ->whereNotNull('run_answers.chosen_option_index')
            ->where('run_answers.is_correct', false)
            ->groupBy('run_answers.question_id', 'run_answers.chosen_option_index')
            ->select([
                'run_answers.question_id',
                'run_answers.chosen_option_index',
                DB::raw('count(*) as picks'),
            ])
            ->get();

        $best = [];

        foreach ($rows as $row) {
            $questionId = (int) $row->question_id;
            $picks = (int) $row->picks;

            if (! isset($best[$questionId])
                || $picks > $best[$questionId]['picks']
                || ($picks === $best[$questionId]['picks']
                    && (int) $row->chosen_option_index < $best[$questionId]['index'])) {
                $best[$questionId] = [
                    'index' => (int) $row->chosen_option_index,
                    'picks' => $picks,
                ];
            }
        }

        return $best;
    }

    /** @return array<int, array<string, mixed>> */
    private function perPlayer(Quiz $quiz): array
    {
        return QuizUserStat::query()
            ->where('quiz_id', $quiz->id)
            ->where('user_id', '!=', $quiz->user_id)
            ->with('user:id,name,avatar_url')
            ->orderByDesc('best_score')
            ->orderByDesc('last_played_at')
            ->get()
            ->map(fn (QuizUserStat $stat): array => [
                'name' => $stat->user->name,
                'avatar_url' => $stat->user->avatar_url,
                'attempts' => $stat->attempts,
                'best_score' => $stat->best_score,
                'last_played_at' => $stat->last_played_at->toDateString(),
            ])
            ->all();
    }

    /** @return array<string, mixed>|null */
    private function guests(Quiz $quiz): ?array
    {
        $runs = $this->countedRuns($quiz)->whereNotNull('guest_token');

        $attempts = $runs->count();

        if ($attempts === 0) {
            return null;
        }

        return [
            'name' => 'Guests',
            'players' => $this->countedRuns($quiz)
                ->whereNotNull('guest_token')
                ->distinct()
                ->count('guest_token'),
            'attempts' => $attempts,
            'best_score' => (int) $this->countedRuns($quiz)
                ->whereNotNull('guest_token')
                ->max('score'),
            'last_played_at' => $this->countedRuns($quiz)
                ->whereNotNull('guest_token')
                ->max('finished_at'),
        ];
    }
}
