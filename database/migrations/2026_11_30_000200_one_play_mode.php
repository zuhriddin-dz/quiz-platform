<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 13 — R13.1. One play mode, and it is not shown to anyone.
 *
 * The spec's two modes existed to offer two trust models: strict was refereed
 * by the server, casual by the browser. Creators were asked to choose, on a
 * page where neither word means anything until you have played both.
 *
 * There is now one mode, the former casual one: all questions are sent at the
 * start, the browser checks each answer against a hash so there is no round
 * trip per question, and the server re-checks every answer on submit.
 *
 * THE COST, STATED PLAINLY: timings are client-reported. The server still
 * proves every answer's correctness (R6.4), so nobody can claim a wrong answer
 * was right — but a modified client can claim it answered instantly and take
 * the full speed bonus. Scores are therefore self-reported, which is what the
 * removed strict mode existed to prevent. This was asked for knowingly, for
 * the instant feedback a round-trip-free loop gives.
 *
 * Columns dropped here are the ones strict mode owned:
 *   - `mode` on both tables: there is nothing left to distinguish.
 *   - `option_orders`: the server's per-run shuffle. The browser shuffles its
 *     own copy now and maps back when it submits.
 *   - `current_index` / `current_issued_at`: the server-side cursor and clock
 *     for "one question at a time". A run has no live question any more.
 *
 * R0.4 — runs on Postgres and SQLite alike.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Existing strict quizzes become playable under the one remaining
        // engine. Done in SQL rather than through the model on purpose: a
        // published quiz's `mode` is immutable (R4.2) and the guard would
        // refuse, correctly, since this is a migration and not an edit.
        DB::table('quizzes')->where('mode', '!=', 'casual')->update(['mode' => 'casual']);
        DB::table('quiz_runs')->where('mode', '!=', 'casual')->update(['mode' => 'casual']);

        Schema::table('quizzes', function (Blueprint $table): void {
            $table->dropColumn('mode');
        });

        Schema::table('quiz_runs', function (Blueprint $table): void {
            $table->dropColumn(['mode', 'option_orders', 'current_index', 'current_issued_at']);
        });
    }

    public function down(): void
    {
        Schema::table('quizzes', function (Blueprint $table): void {
            $table->string('mode', 16)->default('casual');
        });

        Schema::table('quiz_runs', function (Blueprint $table): void {
            $table->string('mode', 16)->default('casual');
            $table->json('option_orders')->nullable();
            $table->unsignedSmallInteger('current_index')->default(0);
            $table->timestamp('current_issued_at', precision: 3)->nullable();
        });
    }
};
