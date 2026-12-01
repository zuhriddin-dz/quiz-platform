<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\QuizStatus;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Quiz> */
class QuizFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => rtrim($this->faker->sentence(4), '.'),
            'description' => $this->faker->optional()->sentence(12),
            'seconds_per_question' => $this->faker->numberBetween(2, 10),
            'status' => QuizStatus::Draft,
            'is_listed' => true,
            'published_at' => null,
        ];
    }

    public function for($factory, $relationship = null): static
    {
        if ($relationship === null && ($factory instanceof User || $factory instanceof UserFactory)) {
            $relationship = 'creator';
        }

        return parent::for($factory, $relationship);
    }

    public function published(): static
    {
        return $this->state(fn (): array => ['published_at' => now()])
            ->afterCreating(function (Quiz $quiz): void {
                $quiz->status = QuizStatus::Published;
                $quiz->saveQuietly();
            });
    }

    public function unpublished(): static
    {
        // Unpublished means it WAS published, so published_at stands.
        return $this->state(fn (): array => ['published_at' => now()->subDay()])
            ->afterCreating(function (Quiz $quiz): void {
                $quiz->status = QuizStatus::Unpublished;
                $quiz->saveQuietly();
            });
    }

    /** Link-only: reachable by ULID, absent from Explore (R7.1). */
    public function unlisted(): static
    {
        return $this->state(fn (): array => ['is_listed' => false]);
    }

    public function withStats(int $runs, float $averageFraction = 0.5, int $maxScorePerRun = 100): static
    {
        $maxSum = $runs * $maxScorePerRun;

        return $this->state(fn (): array => [
            'runs_count' => $runs,
            'score_sum' => (int) round($maxSum * $averageFraction),
            'max_score_sum' => $maxSum,
        ]);
    }

    public function withUpvotes(int $count): static
    {
        return $this->state(fn (): array => ['upvotes_count' => $count]);
    }

    public function withQuestions(int $count = 5): static
    {
        return $this->has(QuestionFactory::new()->count($count)->sequence(
            ...array_map(static fn (int $i): array => ['position' => $i], range(1, $count))
        ), 'questions');
    }

    public function withSpecificQuestions(QuestionFactory ...$questions): static
    {
        $factory = $this;

        foreach ($questions as $question) {
            $factory = $factory->has($question, 'questions');
        }

        return $factory;
    }
}
