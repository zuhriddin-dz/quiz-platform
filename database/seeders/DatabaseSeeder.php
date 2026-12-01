<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Quiz;
use App\Models\QuizRun;
use App\Models\QuizUserStat;
use App\Models\QuizVote;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('The dev seeder must never run in production.');
        }

        if (app()->environment('testing')) {
            $this->command?->warn('DatabaseSeeder skipped: tests build their own data.');

            return;
        }

        $creators = User::factory()->count(3)->create();
        $players = User::factory()->count(5)->create();

        foreach ($creators as $creator) {
            // Published and listed: the Explore case.
            $listed = Quiz::factory()
                ->for($creator)
                ->published()
                ->withQuestions(6)
                ->withStats(runs: 24, averageFraction: 0.29)
                ->withUpvotes(random_int(0, 40))
                ->create();

            // Published but unlisted: reachable by link only.
            Quiz::factory()
                ->for($creator)
                ->published()
                ->unlisted()
                ->withQuestions(5)
                ->create();

            // A draft, so the editor has something to open.
            Quiz::factory()
                ->for($creator)
                ->withQuestions(3)
                ->create();

            // An unpublished quiz, for the "Unavailable" states.
            Quiz::factory()
                ->for($creator)
                ->unpublished()
                ->withQuestions(5)
                ->withStats(runs: 11, averageFraction: 0.18)
                ->create();

            $this->addPlayHistory($listed, $players);
        }

        $this->command?->info('Seeded 3 creators, 5 players and 12 quizzes.');
    }

    private function addPlayHistory(Quiz $quiz, iterable $players): void
    {
        $maxScore = $quiz->questions()->count() * 20;

        foreach ($players as $player) {
            $score = random_int(0, $maxScore);

            QuizRun::factory()
                ->for($quiz)
                ->forUser($player)
                ->completed($score, $maxScore)
                ->create();

            QuizUserStat::factory()
                ->for($player)
                ->for($quiz)
                ->scored($score, $maxScore)
                ->create();

            // Guests play too, and leave no stats row behind.
            QuizRun::factory()
                ->for($quiz)
                ->forGuest()
                ->completed(random_int(0, $maxScore), $maxScore)
                ->create();

            QuizVote::factory()->for($player)->for($quiz)->create();
        }
    }
}
