<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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
            $table->unsignedSmallInteger('correct_count')->default(0);
        });

        Schema::table('run_answers', function (Blueprint $table): void {
            // Zero for a wrong answer, a timeout or a lost tab.
            $table->unsignedSmallInteger('points')->default(0);
        });

        Schema::table('quiz_user_stats', function (Blueprint $table): void {
            $table->dropColumn(['best_reached', 'passed', 'first_passed_at']);

            $table->unsignedInteger('best_score')->default(0);

            $table->unsignedInteger('max_score')->default(0);
        });
    }

    public function down(): void
    {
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
