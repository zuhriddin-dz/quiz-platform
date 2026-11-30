<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 12 — R12.1, R12.2, R12.4.
 *
 * Runs stop being sudden death and start being scored, which changes what the
 * schema is recording rather than adding to it:
 *
 *   - `reached` answered "how far did they get before dying". Nobody dies now,
 *     so every run reaches the end and the column records nothing.
 *   - `failure_reason` on a RUN answered "what killed it". Nothing kills a run
 *     now. It stays on `run_answers`, where it still says why one question
 *     scored zero.
 *   - `passed` / `passes_count` / `first_passed_at` / `best_reached` encoded a
 *     binary outcome the product no longer has (R12.4).
 *
 * `max_score` is stored per run rather than derived from the quiz. A published
 * quiz is immutable (R4.2) so the question count cannot drift — but a score
 * has to stay interpretable on its own, and "78" means nothing without "out
 * of 100". This is the same reasoning that already stores `question_order` on
 * the run.
 *
 * Sums rather than averages on `quizzes`, matching the `reached_sum` they
 * replace: a running total can be incremented inside the transaction that
 * finishes a run, and the average is derived on read.
 *
 * R0.4 — every statement here runs on Postgres and on SQLite. No column uses a
 * driver-specific type, and `dropColumn` is native on both.
 *
 * NOTE: this is destructive on the live database. Existing runs lose `reached`
 * and `passed`, and they cannot be converted: the points a run would have
 * earned depend on per-answer timings for questions it never reached.
 */
return new class extends Migration
{
    public function up(): void
    {
        /*
         * `RunStatus` loses Passed and Failed, so every existing row carrying
         * one of those becomes unreadable the moment the enum cast runs — a
         * ValueError on the first query, not a quiet wrong answer.
         *
         * Both collapse to `completed`: under R12.1 a run that reached a
         * verdict is simply a run that finished. `abandoned` and `in_progress`
         * still mean exactly what they meant.
         */
        DB::table('quiz_runs')
            ->whereIn('status', ['passed', 'failed'])
            ->update(['status' => 'completed']);

        Schema::table('quizzes', function (Blueprint $table): void {
            $table->dropColumn(['passes_count', 'reached_sum']);

            // R2.4 — still excluding the creator's own runs.
            $table->unsignedBigInteger('score_sum')->default(0);
            $table->unsignedBigInteger('max_score_sum')->default(0);
        });

        Schema::table('quiz_runs', function (Blueprint $table): void {
            $table->dropColumn(['reached', 'failure_reason']);

            $table->unsignedInteger('score')->default(0);
            $table->unsignedInteger('max_score')->default(0);
            // Kept alongside the score because analytics asks both "how well
            // did they do" and "how many did they know", and the second is not
            // recoverable from the first once speed is in the number.
            $table->unsignedSmallInteger('correct_count')->default(0);
        });

        Schema::table('run_answers', function (Blueprint $table): void {
            // Zero for a wrong answer, a timeout or a lost tab.
            $table->unsignedSmallInteger('points')->default(0);
        });

        Schema::table('quiz_user_stats', function (Blueprint $table): void {
            $table->dropColumn(['best_reached', 'passed', 'first_passed_at']);

            // A running maximum, like `best_reached` was: set on finish, never
            // recomputed by scanning runs.
            $table->unsignedInteger('best_score')->default(0);

            /*
             * What that best run was out of.
             *
             * Stored rather than derived from the quiz's question count for
             * two reasons. "Best: 78/100" has to read on its own, and R8.2's
             * "do not suggest a quiz the viewer has already finished with"
             * becomes `best_score >= max_score` — a column comparison inside
             * the existing anti-join, rather than a count per candidate row.
             */
            $table->unsignedInteger('max_score')->default(0);
        });
    }

    public function down(): void
    {
        /*
         * Irreversible in substance, not in shape. `completed` cannot be split
         * back into passed and failed, because what distinguished them was
         * `reached` against the question count — a column this migration
         * dropped. Everything lands on `failed`, which is at least a status
         * the old enum accepts.
         */
        DB::table('quiz_runs')
            ->where('status', 'completed')
            ->update(['status' => 'failed']);

        Schema::table('quizzes', function (Blueprint $table): void {
            $table->dropColumn(['score_sum', 'max_score_sum']);

            $table->unsignedInteger('passes_count')->default(0);
            $table->unsignedBigInteger('reached_sum')->default(0);
        });

        Schema::table('quiz_runs', function (Blueprint $table): void {
            $table->dropColumn(['score', 'max_score', 'correct_count']);

            $table->string('failure_reason', 16)->nullable();
            $table->unsignedSmallInteger('reached')->default(0);
        });

        Schema::table('run_answers', function (Blueprint $table): void {
            $table->dropColumn('points');
        });

        Schema::table('quiz_user_stats', function (Blueprint $table): void {
            $table->dropColumn(['best_score', 'max_score']);

            $table->unsignedSmallInteger('best_reached')->default(0);
            $table->boolean('passed')->default(false);
            $table->timestamp('first_passed_at')->nullable();
        });
    }
};
