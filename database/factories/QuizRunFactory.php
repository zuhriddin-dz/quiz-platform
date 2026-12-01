<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\RunStatus;
use App\Models\Quiz;
use App\Models\QuizRun;
use App\Models\User;
use App\Support\GuestToken;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<QuizRun> */
class QuizRunFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'quiz_id' => Quiz::factory()->published(),
            'user_id' => User::factory(),
            'guest_token' => null,
            'question_order' => [],
            'salt' => null,
            'status' => RunStatus::InProgress,
            'score' => 0,
            'max_score' => 0,
            'correct_count' => 0,
            'started_at' => now(),
            'finished_at' => null,
        ];
    }

    /** R2.3 — a guest run has a token and NO user. */
    public function forGuest(?string $token = null): static
    {
        return $this->state(fn (): array => [
            'user_id' => null,
            'guest_token' => $token ?? GuestToken::generate(),
        ]);
    }

    public function forUser(User $user): static
    {
        return $this->state(fn (): array => [
            'user_id' => $user->id,
            'guest_token' => null,
        ]);
    }

    /** @param  array<int, int>  $questionIds */
    public function withOrder(array $questionIds): static
    {
        return $this->state(fn (): array => [
            'question_order' => $questionIds,
        ]);
    }

    public function completed(int $score = 70, int $maxScore = 100, ?int $correctCount = null): static
    {
        return $this->state(fn (): array => [
            'status' => RunStatus::Completed,
            'score' => $score,
            'max_score' => $maxScore,
            'correct_count' => $correctCount ?? (int) round($score / 20),
            'finished_at' => now(),
        ]);
    }

    /** Every question right, which is what used to be a pass. */
    public function perfect(int $questions = 5): static
    {
        return $this->completed($questions * 20, $questions * 20, $questions);
    }

    /** Superseded by a new run, or closed by an unpublish (R4.4). */
    public function abandoned(): static
    {
        return $this->state(fn (): array => [
            'status' => RunStatus::Abandoned,
            'finished_at' => now(),
        ]);
    }
}
