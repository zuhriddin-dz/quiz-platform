<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Quiz;
use App\Models\QuizUserStat;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuizUserStat>
 */
class QuizUserStatFactory extends Factory
{
    /**
     * An ordinary standing: played a few times, scored middlingly.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'quiz_id' => Quiz::factory()->published(),
            'attempts' => $this->faker->numberBetween(1, 8),
            'best_score' => $this->faker->numberBetween(0, 80),
            'max_score' => 100,
            'last_played_at' => now(),
        ];
    }

    public function scored(int $bestScore, int $maxScore = 100): static
    {
        return $this->state(fn (): array => [
            'best_score' => $bestScore,
            'max_score' => $maxScore,
        ]);
    }

    /** Full marks — what R8.2 now means by "already finished with". */
    public function aced(int $maxScore = 100): static
    {
        return $this->scored($maxScore, $maxScore);
    }

    public function lastPlayed(\DateTimeInterface $at): static
    {
        return $this->state(fn (): array => ['last_played_at' => $at]);
    }
}
