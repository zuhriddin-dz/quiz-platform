<?php

declare(strict_types=1);

use App\Actions\Run\FinishRun;
use App\Models\Quiz;
use App\Models\QuizRun;
use App\Models\QuizUserStat;
use App\Models\User;

/**
 * Phase 5 gate — R5.11, and the creator-exclusion half of R7.4.
 *
 * These drive FinishRun directly: the HTTP path is covered by StrictRunTest,
 * and the bookkeeping is easier to pin down without playing five questions.
 */
function finishedRun(Quiz $quiz, ?User $player, int $score, int $maxScore = 100): QuizRun
{
    $run = $player === null
        ? QuizRun::factory()->for($quiz)->forGuest()->create()
        : QuizRun::factory()->for($quiz)->forUser($player)->create();

    app(FinishRun::class)->complete($run, $score, $maxScore, (int) round($score / 20));

    return $run->fresh();
}

it('increments the quiz counters on a finished run', function () {
    $quiz = Quiz::factory()->published()->create();

    finishedRun($quiz, User::factory()->create(), score: 60);

    $quiz->refresh();

    expect($quiz->runs_count)->toBe(1)
        ->and($quiz->score_sum)->toBe(60)
        ->and($quiz->max_score_sum)->toBe(100);
});

it('accumulates the score sums', function () {
    $quiz = Quiz::factory()->published()->create();

    finishedRun($quiz, User::factory()->create(), score: 100);

    $quiz->refresh();

    expect($quiz->runs_count)->toBe(1)
        ->and($quiz->score_sum)->toBe(100)
        ->and($quiz->max_score_sum)->toBe(100);
});

it('excludes the creator’s own run from the counters', function () {
    $creator = User::factory()->create();
    $quiz = Quiz::factory()->for($creator)->published()->create();

    finishedRun($quiz, $creator, score: 100);

    $quiz->refresh();

    expect($quiz->runs_count)->toBe(0)
        ->and($quiz->score_sum)->toBe(0)
        ->and($quiz->max_score_sum)->toBe(0);
});

it('still records the creator’s own run and their stats row', function () {
    // Excluded from PUBLIC counters, not erased: the creator still sees their
    // own attempts and best result.
    $creator = User::factory()->create();
    $quiz = Quiz::factory()->for($creator)->published()->create();

    finishedRun($quiz, $creator, score: 80);

    expect(QuizRun::count())->toBe(1)
        ->and(QuizUserStat::where('user_id', $creator->id)->sole()->attempts)->toBe(1);
});

it('counts a guest run toward the public counters', function () {
    $quiz = Quiz::factory()->published()->create();

    finishedRun($quiz, null, score: 40);

    expect($quiz->fresh()->runs_count)->toBe(1)
        ->and($quiz->fresh()->score_sum)->toBe(40);
});

it('creates no stats row for a guest', function () {
    // Which is exactly why guest history cannot be migrated at signup.
    $quiz = Quiz::factory()->published()->create();

    finishedRun($quiz, null, score: 40);

    expect(QuizUserStat::count())->toBe(0);
});

it('upserts one stats row per player per quiz', function () {
    $quiz = Quiz::factory()->published()->create();
    $player = User::factory()->create();

    finishedRun($quiz, $player, score: 40);
    finishedRun($quiz, $player, score: 80);
    finishedRun($quiz, $player, score: 20);

    $stat = QuizUserStat::sole();

    expect($stat->attempts)->toBe(3)
        // A running maximum, not the latest.
        // A running maximum: the last run scored 20 and must not lower it.
        ->and($stat->best_score)->toBe(80)
        ->and($stat->max_score)->toBe(100);
});

it('moves last_played_at forward on every attempt', function () {
    $quiz = Quiz::factory()->published()->create();
    $player = User::factory()->create();

    finishedRun($quiz, $player, score: 100);
    $firstPlay = QuizUserStat::sole()->last_played_at;

    $this->travel(2)->hours();

    finishedRun($quiz, $player, score: 100);

    // It drives the sidebar's "recent plays" ordering, so it has to move even
    // when nothing about the score changed.
    expect(QuizUserStat::sole()->last_played_at->timestamp)->toBeGreaterThan($firstPlay->timestamp)
        ->and(QuizUserStat::sole()->attempts)->toBe(2);
});

it('keeps the best score after a weaker later attempt', function () {
    $quiz = Quiz::factory()->published()->create();
    $player = User::factory()->create();

    finishedRun($quiz, $player, score: 100);
    finishedRun($quiz, $player, score: 20);

    expect(QuizUserStat::sole()->best_score)->toBe(100)
        ->and(QuizUserStat::sole()->attempts)->toBe(2);
});

it('closes the run and clears the live cursor', function () {
    $quiz = Quiz::factory()->published()->create();

    $run = finishedRun($quiz, User::factory()->create(), score: 60);

    expect($run->status->isFinished())->toBeTrue()
        ->and($run->finished_at)->not->toBeNull()
        ->and($run->current_issued_at)->toBeNull()
        ->and($run->score)->toBe(60);
});

it('returns the stats the result screen needs', function () {
    $quiz = Quiz::factory()->published()->create();
    $player = User::factory()->create();

    $run = QuizRun::factory()->for($quiz)->forUser($player)->create();

    $stats = app(FinishRun::class)->complete($run, 80, 100, 4);

    expect($stats['attempt'])->toBe(1)
        ->and($stats['best_score'])->toBe(80)
        ->and($stats['is_best'])->toBeTrue();
});

it('returns nulls for a guest, so the result screen hides the stats line', function () {
    $run = QuizRun::factory()->for(Quiz::factory()->published()->create())->forGuest()->create();

    $stats = app(FinishRun::class)->complete($run, 20, 100, 1);

    expect($stats['attempt'])->toBeNull()
        ->and($stats['best_score'])->toBeNull()
        ->and($stats['is_best'])->toBeFalse();
});

it('leaves averages derivable from the counters', function () {
    $quiz = Quiz::factory()->published()->create();

    // 10 runs so the public floor is cleared. 480 points out of 1000.
    foreach ([100, 100, 100, 40, 40, 40, 20, 20, 20, 0] as $score) {
        finishedRun($quiz, User::factory()->create(), $score);
    }

    $quiz->refresh();

    expect($quiz->runs_count)->toBe(10)
        ->and($quiz->score_sum)->toBe(480)
        ->and($quiz->max_score_sum)->toBe(1000)
        ->and($quiz->averageScore())->toBe(48.0)
        ->and($quiz->averageScoreFraction())->toBe(0.48);
});
